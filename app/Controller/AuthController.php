<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuditLog;
use App\Utils\Config;
use App\Utils\MailerInterface;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use Throwable;

/**
 * Authentication, account creation, password reset and e-mail verification.
 *
 * Security notes:
 *  - Password reset and e-mail verification tokens are random, stored hashed,
 *    single-use and expire after a configurable delay.
 *  - Unknown e-mail addresses and inactive accounts produce the same response
 *    as a successful reset request, preventing account enumeration.
 */
class AuthController extends BaseController
{
    private const RESET_REQUEST_WINDOW = 900;
    private const RESET_REQUEST_LIMIT = 3;

    private SimplePdo $db;
    private Config $config;
    private MailerInterface $mailer;
    private ?AuditLog $auditLog;

    /** @param Engine $app */
    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        Config $config,
        MailerInterface $mailer,
        ?AuditLog $auditLog = null
    ) {
        parent::__construct($app, $session);
        $this->db = $db;
        $this->config = $config;
        $this->mailer = $mailer;
        $this->auditLog = $auditLog;
    }

    public function registerForm(): void
    {
        if ($this->session->get('auth.user_id') !== null) {
            $this->redirectTo('');
            return;
        }
        $this->renderAuth('auth/register', 'Inscription');
    }

    public function register(): void
    {
        $nom = $this->postParam('nom');
        $email = strtolower($this->postParam('email'));
        $password = $this->postRaw('password');

        if (!$this->validCsrf()) {
            $this->renderAuth(
                'auth/register',
                'Inscription',
                'Votre session a expiré. Veuillez réessayer.',
                ['nom' => $nom, 'email' => $email]
            );
            return;
        }

        if (
            $nom === ''
            || mb_strlen($nom) > 100
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || mb_strlen($email) > 150
            || strlen($password) < 10
            || strlen($password) > 200
        ) {
            $this->renderAuth(
                'auth/register',
                'Inscription',
                'Veuillez saisir un nom, un e-mail valide et un mot de passe de 10 à 200 caractères.',
                ['nom' => $nom, 'email' => $email]
            );
            return;
        }

        $exists = $this->db->fetchRow('SELECT id FROM utilisateurs WHERE email = ?', [$email]);
        if ($exists !== null) {
            $this->renderAuth(
                'auth/register',
                'Inscription',
                'Cet e-mail est déjà utilisé.',
                ['nom' => $nom, 'email' => $email]
            );
            return;
        }

        $verificationToken = bin2hex(random_bytes(32));
        $verificationHash = hash('sha256', $verificationToken);
        $verificationTtl = $this->emailVerificationTtlHours();
        $userId = 0;

        try {
            $this->db->beginTransaction();
            $this->db->runQuery(
                'INSERT INTO utilisateurs (nom, email, mot_de_passe, role, actif, email_verifie)
                 VALUES (?, ?, ?, ?, 1, 0)',
                [$nom, $email, password_hash($password, PASSWORD_DEFAULT), 'guichetier']
            );
            $userId = (int) $this->db->lastInsertId();
            $this->db->runQuery(
                "INSERT INTO email_verifications (utilisateur_id, token_hash, expire_le, cree_le)
                 VALUES (?, ?, datetime('now', ?), datetime('now'))",
                [$userId, $verificationHash, '+' . $verificationTtl . ' hours']
            );
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->renderAuth(
                'auth/register',
                'Inscription',
                "L'inscription a échoué. Veuillez réessayer.",
                ['nom' => $nom, 'email' => $email]
            );
            return;
        }

        $verifyUrl = $this->absoluteUrl('verifier-email/' . $verificationToken);
        $this->mailer->send(
            $email,
            "Vérifiez votre adresse e-mail — RideM'lamina",
            $this->verificationEmailBody($nom, $verifyUrl, $verificationTtl)
        );

        $this->audit('auth.registered', 'utilisateur', $userId, ['email' => $email]);
        $this->audit('account.email_verification_sent', 'utilisateur', $userId, ['email' => $email]);

        $this->flash(
            'success',
            'Inscription réussie. Un e-mail de vérification vient de vous être envoyé.'
        );
        $this->redirectTo('login');
    }

    public function loginForm(): void
    {
        if ($this->session->get('auth.user_id') !== null) {
            $this->redirectTo('');
            return;
        }
        $this->renderAuth('auth/login', 'Connexion');
    }

    public function login(): void
    {
        $email = strtolower($this->postParam('email'));
        $password = $this->postRaw('password');

        if (!$this->validCsrf()) {
            $this->renderAuth('auth/login', 'Connexion', 'Votre session a expiré. Veuillez réessayer.', ['email' => $email]);
            return;
        }

        $key = 'login_attempts:' . hash('sha256', $email);
        $attempts = (int) $this->session->get($key, 0);
        if ($attempts >= 5) {
            $this->audit('auth.login_blocked', 'utilisateur', null, ['email' => $email]);
            $this->renderAuth('auth/login', 'Connexion', 'Identifiants invalides.', ['email' => $email]);
            return;
        }

        $user = $this->db->fetchRow(
            'SELECT id, nom, email, mot_de_passe, role, actif, email_verifie
             FROM utilisateurs WHERE email = ? LIMIT 1',
            [$email]
        );
        $valid = $user !== null
            && (int) $user['actif'] === 1
            && password_verify($password, (string) $user['mot_de_passe']);

        if (!$valid) {
            $this->session->set($key, $attempts + 1);
            $this->audit(
                'auth.login_failed',
                'utilisateur',
                $user !== null ? (int) $user['id'] : null,
                ['email' => $email]
            );
            $this->renderAuth('auth/login', 'Connexion', 'Identifiants invalides.', ['email' => $email]);
            return;
        }

        $this->session->delete($key);
        $this->session->regenerate(true);
        $this->session->set('auth.user_id', (int) $user['id']);
        $this->session->set('auth.name', (string) $user['nom']);
        $this->session->set('auth.role', (string) $user['role']);
        $this->session->set('auth.login_at', time());

        $this->audit('auth.login', 'utilisateur', (int) $user['id'], [
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
        ]);

        $message = 'Connexion réussie.';
        if ((int) ($user['email_verifie'] ?? 1) === 0) {
            $message .= " Votre adresse e-mail n'est pas encore vérifiée.";
        }
        $this->flash('success', $message);
        $this->redirectTo('');
    }

    public function logout(): void
    {
        if (!$this->validCsrf()) {
            $this->flash('error', 'Impossible de terminer la déconnexion.');
            $this->redirectTo('');
            return;
        }

        $userId = $this->session->get('auth.user_id');
        $this->audit('auth.logout', 'utilisateur', is_numeric($userId) ? (int) $userId : null);

        $id = $this->session->id();
        if ($id !== null) {
            $this->session->destroy($id);
        }

        // Also clear the keys explicitly so in-memory sessions (and any handler
        // that could not destroy its file) end up logged out.
        $this->session->delete('auth.user_id');
        $this->session->delete('auth.name');
        $this->session->delete('auth.role');
        $this->session->delete('auth.login_at');

        $this->redirectTo('');
    }

    public function forgotPasswordForm(): void
    {
        if ($this->session->get('auth.user_id') !== null) {
            $this->redirectTo('');
            return;
        }
        $this->renderAuth('auth/forgot_password', 'Mot de passe oublié');
    }

    public function sendResetLink(): void
    {
        $email = strtolower($this->postParam('email'));

        if (!$this->validCsrf()) {
            $this->renderAuth(
                'auth/forgot_password',
                'Mot de passe oublié',
                'Votre session a expiré. Veuillez réessayer.',
                ['email' => $email]
            );
            return;
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $this->renderAuth(
                'auth/forgot_password',
                'Mot de passe oublié',
                'Saisissez une adresse e-mail valide.',
                ['email' => $email]
            );
            return;
        }

        $notice = $this->passwordResetNotice();

        if (!$this->allowPasswordResetRequest($email)) {
            $this->renderAuth('auth/forgot_password', 'Mot de passe oublié', '', ['email' => $email], $notice);
            return;
        }

        $user = $this->db->fetchRow(
            'SELECT id, nom, email, actif FROM utilisateurs WHERE email = ? LIMIT 1',
            [$email]
        );

        if ($user === null || (int) $user['actif'] !== 1) {
            // Same message and page for known and unknown addresses: no account enumeration.
            $this->renderAuth('auth/forgot_password', 'Mot de passe oublié', '', ['email' => $email], $notice);
            return;
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $ttl = $this->passwordResetTtlMinutes();

        try {
            $this->db->beginTransaction();
            $this->db->runQuery(
                "UPDATE password_resets SET utilise_le = datetime('now')
                 WHERE utilisateur_id = ? AND utilise_le IS NULL",
                [(int) $user['id']]
            );
            $this->db->runQuery(
                "INSERT INTO password_resets (utilisateur_id, token_hash, expire_le, demande_ip, cree_le)
                 VALUES (?, ?, datetime('now', ?), ?, datetime('now'))",
                [
                    (int) $user['id'],
                    $tokenHash,
                    '+' . $ttl . ' minutes',
                    $this->clientIp(),
                ]
            );
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->renderAuth('auth/forgot_password', 'Mot de passe oublié', '', ['email' => $email], $notice);
            return;
        }

        $resetUrl = $this->absoluteUrl('reinitialiser-mot-de-passe/' . $token);
        $this->mailer->send(
            (string) $user['email'],
            "Réinitialisation de votre mot de passe — RideM'lamina",
            $this->passwordResetEmailBody((string) $user['nom'], $resetUrl, $ttl)
        );

        $this->audit(
            'password.reset_requested',
            'utilisateur',
            (int) $user['id'],
            ['email' => (string) $user['email']]
        );
        $this->renderAuth('auth/forgot_password', 'Mot de passe oublié', '', ['email' => $email], $notice);
    }

    public function resetPasswordForm(string $token): void
    {
        $record = $this->findValidResetToken($token);
        if ($record === null) {
            $this->renderAuth(
                'auth/reset_password',
                'Nouveau mot de passe',
                'Ce lien est invalide, a expiré ou a déjà été utilisé. Demandez un nouveau lien.',
                ['token' => '', 'tokenValid' => false]
            );
            return;
        }

        $this->renderAuth(
            'auth/reset_password',
            'Nouveau mot de passe',
            '',
            ['token' => $token, 'tokenValid' => true]
        );
    }

    public function resetPassword(): void
    {
        $token = $this->postParam('token');
        $password = $this->postRaw('password');
        $confirmation = $this->postRaw('password_confirmation');

        if (!$this->validCsrf()) {
            $this->renderAuth(
                'auth/reset_password',
                'Nouveau mot de passe',
                'Votre session a expiré. Veuillez réessayer.',
                ['token' => $token, 'tokenValid' => true]
            );
            return;
        }

        $record = $this->findValidResetToken($token);
        if ($record === null) {
            $this->renderAuth(
                'auth/reset_password',
                'Nouveau mot de passe',
                'Ce lien est invalide, a expiré ou a déjà été utilisé. Demandez un nouveau lien.',
                ['token' => '', 'tokenValid' => false]
            );
            return;
        }

        if (strlen($password) < 10) {
            $this->renderAuth(
                'auth/reset_password',
                'Nouveau mot de passe',
                'Le nouveau mot de passe doit contenir au moins 10 caractères.',
                ['token' => $token, 'tokenValid' => true]
            );
            return;
        }
        if (strlen($password) > 200) {
            $this->renderAuth(
                'auth/reset_password',
                'Nouveau mot de passe',
                'Le nouveau mot de passe ne doit pas dépasser 200 caractères.',
                ['token' => $token, 'tokenValid' => true]
            );
            return;
        }
        if ($confirmation !== $password) {
            $this->renderAuth(
                'auth/reset_password',
                'Nouveau mot de passe',
                'La confirmation ne correspond pas au nouveau mot de passe.',
                ['token' => $token, 'tokenValid' => true]
            );
            return;
        }

        $tokenHash = hash('sha256', $token);
        $userId = (int) $record['utilisateur_id'];

        try {
            $this->db->beginTransaction();

            // Atomic single-use check: two simultaneous submissions cannot both consume the token.
            $consumed = $this->db->runQuery(
                "UPDATE password_resets SET utilise_le = datetime('now')
                 WHERE token_hash = ? AND utilise_le IS NULL AND expire_le > datetime('now')",
                [$tokenHash]
            );
            if ($consumed->rowCount() !== 1) {
                $this->db->rollBack();
                $this->renderAuth(
                    'auth/reset_password',
                    'Nouveau mot de passe',
                    'Ce lien est invalide, a expiré ou a déjà été utilisé. Demandez un nouveau lien.',
                    ['token' => '', 'tokenValid' => false]
                );
                return;
            }

            $this->db->runQuery(
                "UPDATE utilisateurs SET mot_de_passe = ?, modifie_le = datetime('now') WHERE id = ?",
                [password_hash($password, PASSWORD_DEFAULT), $userId]
            );
            $this->db->runQuery(
                "UPDATE password_resets SET utilise_le = datetime('now')
                 WHERE utilisateur_id = ? AND utilise_le IS NULL",
                [$userId]
            );

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->renderAuth(
                'auth/reset_password',
                'Nouveau mot de passe',
                'La réinitialisation a échoué. Veuillez réessayer.',
                ['token' => '', 'tokenValid' => false]
            );
            return;
        }

        $this->audit(
            'password.reset',
            'utilisateur',
            $userId,
            ['email' => (string) ($record['email'] ?? '')]
        );
        $this->flash(
            'success',
            'Votre mot de passe a été réinitialisé. Vous pouvez maintenant vous connecter.'
        );
        $this->redirectTo('login');
    }

    public function verifyEmail(string $token): void
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            $this->renderAuth(
                'auth/verify_email',
                "Vérification de l'adresse e-mail",
                'Ce lien de vérification est invalide ou a expiré.'
            );
            return;
        }

        $tokenHash = hash('sha256', $token);
        $userId = 0;

        try {
            $this->db->beginTransaction();
            $consumed = $this->db->runQuery(
                "UPDATE email_verifications SET utilise_le = datetime('now')
                 WHERE token_hash = ? AND utilise_le IS NULL AND expire_le > datetime('now')",
                [$tokenHash]
            );
            if ($consumed->rowCount() !== 1) {
                $this->db->rollBack();
                $this->renderAuth(
                    'auth/verify_email',
                    "Vérification de l'adresse e-mail",
                    'Ce lien de vérification est invalide, a expiré ou a déjà été utilisé.'
                );
                return;
            }

            $row = $this->db->fetchRow(
                'SELECT utilisateur_id FROM email_verifications WHERE token_hash = ?',
                [$tokenHash]
            );
            if ($row === null) {
                $this->db->rollBack();
                $this->renderAuth(
                    'auth/verify_email',
                    "Vérification de l'adresse e-mail",
                    'Impossible de vérifier cette adresse e-mail.'
                );
                return;
            }

            $userId = (int) $row['utilisateur_id'];
            $this->db->runQuery(
                "UPDATE utilisateurs
                 SET email_verifie = 1, email_verifie_le = datetime('now'), modifie_le = datetime('now')
                 WHERE id = ?",
                [$userId]
            );

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->renderAuth(
                'auth/verify_email',
                "Vérification de l'adresse e-mail",
                'La vérification a échoué. Veuillez réessayer.'
            );
            return;
        }

        $this->audit('account.email_verified', 'utilisateur', $userId);
        $this->renderAuth(
            'auth/verify_email',
            "Vérification de l'adresse e-mail",
            '',
            [],
            'Votre adresse e-mail a bien été vérifiée. Vous pouvez maintenant vous connecter.'
        );
    }

    public function forbidden(): void
    {
        $this->renderPage('auth/forbidden', ['title' => 'Accès refusé'], 403);
    }

    /** @param array<string,string|bool> $values */
    private function renderAuth(
        string $template,
        string $title,
        string $error = '',
        array $values = [],
        string $notice = ''
    ): void {
        $this->renderPage($template, [
            'title' => $title,
            'error' => $error,
            'notice' => $notice,
            'values' => $values,
        ]);
    }

    private function postRaw(string $name): string
    {
        $value = $this->app->request()->data[$name] ?? '';
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * @return array<string,mixed>|null
     */
    private function findValidResetToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        $row = $this->db->fetchRow(
            "SELECT pr.id, pr.utilisateur_id, pr.expire_le, u.email, u.nom
             FROM password_resets pr
             JOIN utilisateurs u ON u.id = pr.utilisateur_id
             WHERE pr.token_hash = ? AND pr.utilise_le IS NULL AND pr.expire_le > datetime('now')
             LIMIT 1",
            [hash('sha256', $token)]
        );
        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'utilisateur_id' => (int) $row['utilisateur_id'],
            'expire_le' => (string) $row['expire_le'],
            'email' => (string) $row['email'],
            'nom' => (string) $row['nom'],
        ];
    }

    private function allowPasswordResetRequest(string $email): bool
    {
        $key = 'password_reset_requests:' . hash('sha256', $email);
        $raw = $this->session->get($key, []);
        $requests = is_array($raw) ? $raw : [];
        $now = time();
        $recent = [];

        foreach ($requests as $timestamp) {
            if (is_numeric($timestamp) && (int) $timestamp > $now - self::RESET_REQUEST_WINDOW) {
                $recent[] = (int) $timestamp;
            }
        }

        if (count($recent) >= self::RESET_REQUEST_LIMIT) {
            $this->session->set($key, $recent);
            return false;
        }

        $recent[] = $now;
        $this->session->set($key, $recent);
        return true;
    }

    private function passwordResetTtlMinutes(): int
    {
        $ttl = (int) $this->config->get('security.password_reset_ttl', 60);
        return max(5, min(1440, $ttl));
    }

    private function emailVerificationTtlHours(): int
    {
        $ttl = (int) $this->config->get('security.email_verification_ttl', 24);
        return max(1, min(168, $ttl));
    }

    private function passwordResetNotice(): string
    {
        return 'Si un compte correspond à cette adresse, un e-mail contenant un lien de réinitialisation vient d\'être envoyé. '
            . 'Le lien est valable ' . $this->passwordResetTtlMinutes()
            . ' minutes et ne peut être utilisé qu\'une seule fois.';
    }

    private function passwordResetEmailBody(string $name, string $url, int $ttlMinutes): string
    {
        $expiresAt = date('d/m/Y à H:i', time() + ($ttlMinutes * 60));

        return 'Bonjour ' . $name . ',' . PHP_EOL . PHP_EOL
            . 'Vous avez demandé la réinitialisation de votre mot de passe RideM\'lamina.' . PHP_EOL . PHP_EOL
            . 'Choisissez un nouveau mot de passe en ouvrant ce lien :' . PHP_EOL
            . $url . PHP_EOL . PHP_EOL
            . 'Ce lien expire le ' . $expiresAt . ' et ne peut être utilisé qu\'une seule fois.' . PHP_EOL
            . 'Si vous n\'êtes pas à l\'origine de cette demande, ignorez simplement cet e-mail.' . PHP_EOL;
    }

    private function verificationEmailBody(string $name, string $url, int $ttlHours): string
    {
        return 'Bonjour ' . $name . ',' . PHP_EOL . PHP_EOL
            . 'Merci de votre inscription sur RideM\'lamina.' . PHP_EOL
            . 'Confirmez votre adresse e-mail en ouvrant ce lien :' . PHP_EOL
            . $url . PHP_EOL . PHP_EOL
            . 'Ce lien expire dans ' . $ttlHours . ' heures et ne peut être utilisé qu\'une seule fois.' . PHP_EOL
            . 'Si vous n\'êtes pas à l\'origine de cette inscription, ignorez cet e-mail.' . PHP_EOL;
    }

    private function absoluteUrl(string $path): string
    {
        $request = $this->app->request();
        $scheme = isset($request->scheme) && $request->scheme !== '' ? $request->scheme : 'http';
        $host = isset($request->host) && $request->host !== '' ? $request->host : 'localhost';

        return $scheme . '://' . $host . $this->baseUrl() . ltrim($path, '/');
    }

    private function clientIp(): ?string
    {
        $request = $this->app->request();
        if (!isset($request->ip) || $request->ip === '') {
            return null;
        }
        return substr($request->ip, 0, 45);
    }

    /**
     * @param array<string,mixed> $details
     */
    private function audit(string $action, ?string $entityType = null, ?int $entityId = null, array $details = []): void
    {
        if ($this->auditLog === null) {
            return;
        }
        $this->auditLog->record($action, $entityType, $entityId, $details);
    }
}
