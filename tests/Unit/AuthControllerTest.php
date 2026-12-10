<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Utils\AuditLog;
use App\Utils\Config;
use Tests\Support\AppTestCase;
use Tests\Support\FakeMailer;

class AuthControllerTest extends AppTestCase
{
    protected function setUp(): void
    {
        $this->boot();
        $this->createSchema(
            "CREATE TABLE utilisateurs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                mot_de_passe TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'guichetier',
                actif INTEGER NOT NULL DEFAULT 1,
                email_verifie INTEGER NOT NULL DEFAULT 1,
                email_verifie_le TEXT,
                cree_le TEXT NOT NULL DEFAULT (datetime('now')),
                modifie_le TEXT NOT NULL DEFAULT (datetime('now'))
            );
            CREATE TABLE password_resets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                utilisateur_id INTEGER NOT NULL,
                token_hash TEXT NOT NULL UNIQUE,
                expire_le TEXT NOT NULL,
                utilise_le TEXT,
                demande_ip TEXT,
                cree_le TEXT NOT NULL DEFAULT (datetime('now'))
            );
            CREATE TABLE email_verifications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                utilisateur_id INTEGER NOT NULL,
                token_hash TEXT NOT NULL UNIQUE,
                expire_le TEXT NOT NULL,
                utilise_le TEXT,
                cree_le TEXT NOT NULL DEFAULT (datetime('now'))
            );
            CREATE TABLE audit_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                utilisateur_id INTEGER,
                utilisateur_nom TEXT,
                utilisateur_role TEXT,
                action TEXT NOT NULL,
                entite TEXT,
                entite_id INTEGER,
                details TEXT,
                ip TEXT,
                user_agent TEXT,
                cree_le TEXT NOT NULL DEFAULT (datetime('now'))
            )"
        );
    }

    public function testLoginSuccessStoresSessionAndAudits(): void
    {
        $userId = $this->createUser('ismael@example.test', 'mot-de-passe-solide');

        $this->withSession(['csrf_token' => 'csrf']);
        $this->withRequest([], [
            'email' => 'ismael@example.test',
            'password' => 'mot-de-passe-solide',
            'csrf_token' => 'csrf',
        ]);

        $this->controller(new FakeMailer())->login();

        $this->assertSame(['/'], $this->redirects);
        $this->assertSame($userId, $this->session->get('auth.user_id'));
        $this->assertSame('guichetier', $this->session->get('auth.role'));
        $this->assertAuditAction('auth.login', $userId);
    }

    public function testLoginFailureUsesGenericMessageAndCountsAttempt(): void
    {
        $this->createUser('ismael@example.test', 'mot-de-passe-solide');

        $this->withSession(['csrf_token' => 'csrf']);
        $this->withRequest([], [
            'email' => 'ismael@example.test',
            'password' => 'mauvais-mot-de-passe',
            'csrf_token' => 'csrf',
        ]);

        $this->controller(new FakeMailer())->login();

        $this->assertSame([], $this->redirects);
        $this->assertSame('auth/login', $this->lastRenderedTemplate());
        $this->assertSame('Identifiants invalides.', $this->lastRenderedData()['error']);
        $key = 'login_attempts:' . hash('sha256', 'ismael@example.test');
        $this->assertSame(1, $this->session->get($key));
        $this->assertAuditAction('auth.login_failed');
    }

    public function testForgotPasswordStoresHashedSingleUseTokenAndSendsMail(): void
    {
        $userId = $this->createUser('ismael@example.test', 'mot-de-passe-solide');

        $this->withSession(['csrf_token' => 'csrf']);
        $this->withRequest([], [
            'email' => 'ismael@example.test',
            'csrf_token' => 'csrf',
        ]);

        $mailer = new FakeMailer();
        $this->controller($mailer)->sendResetLink();

        $this->assertSame('auth/forgot_password', $this->lastRenderedTemplate());
        $this->assertNotSame('', $this->lastRenderedData()['notice']);
        $this->assertCount(1, $mailer->messages);
        $this->assertSame('ismael@example.test', $mailer->messages[0]['to']);

        $token = $this->extractToken($mailer->messages[0]['body'], 'reinitialiser-mot-de-passe');
        $row = $this->db->fetchRow(
            'SELECT token_hash, expire_le, utilise_le FROM password_resets WHERE utilisateur_id = ?',
            [$userId]
        );

        $this->assertNotNull($row);
        $this->assertSame(hash('sha256', $token), (string) $row['token_hash']);
        $this->assertNull($row['utilise_le']);
        $this->assertAuditAction('password.reset_requested', $userId);
    }

    public function testForgotPasswordDoesNotRevealUnknownAddress(): void
    {
        $this->withSession(['csrf_token' => 'csrf']);
        $this->withRequest([], [
            'email' => 'inconnu@example.test',
            'csrf_token' => 'csrf',
        ]);

        $mailer = new FakeMailer();
        $this->controller($mailer)->sendResetLink();

        $this->assertSame('auth/forgot_password', $this->lastRenderedTemplate());
        $this->assertNotSame('', $this->lastRenderedData()['notice']);
        $this->assertSame('', $this->lastRenderedData()['error']);
        $this->assertCount(0, $mailer->messages);
        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM password_resets'));
    }

    public function testResetPasswordConsumesTokenAndRejectsReplay(): void
    {
        $userId = $this->createUser('ismael@example.test', 'mot-de-passe-solide');
        $token = bin2hex(random_bytes(32));
        $this->insertResetToken($userId, $token, '+1 hour');

        $this->withSession(['csrf_token' => 'csrf']);
        $this->withRequest([], [
            'token' => $token,
            'password' => 'nouveau-mot-de-passe',
            'password_confirmation' => 'nouveau-mot-de-passe',
            'csrf_token' => 'csrf',
        ]);

        $this->controller(new FakeMailer())->resetPassword();

        $this->assertSame(['/login'], $this->redirects);
        $hash = (string) $this->db->fetchField('SELECT mot_de_passe FROM utilisateurs WHERE id = ?', [$userId]);
        $this->assertTrue(password_verify('nouveau-mot-de-passe', $hash));
        $this->assertNotNull($this->db->fetchField('SELECT utilise_le FROM password_resets WHERE utilisateur_id = ?', [$userId]));
        $this->assertAuditAction('password.reset', $userId);

        $this->withSession(['csrf_token' => 'csrf']);
        $this->withRequest([], [
            'token' => $token,
            'password' => 'encore-un-autre-mot-de-passe',
            'password_confirmation' => 'encore-un-autre-mot-de-passe',
            'csrf_token' => 'csrf',
        ]);
        $this->redirects = [];
        $this->controller(new FakeMailer())->resetPassword();

        $this->assertSame([], $this->redirects);
        $this->assertSame('auth/reset_password', $this->lastRenderedTemplate());
        $this->assertFalse((bool) $this->lastRenderedData()['values']['tokenValid']);
        $replayedHash = (string) $this->db->fetchField('SELECT mot_de_passe FROM utilisateurs WHERE id = ?', [$userId]);
        $this->assertTrue(password_verify('nouveau-mot-de-passe', $replayedHash));
    }

    public function testResetPasswordRejectsExpiredToken(): void
    {
        $userId = $this->createUser('ismael@example.test', 'mot-de-passe-solide');
        $token = bin2hex(random_bytes(32));
        $this->insertResetToken($userId, $token, '-1 hour');

        $this->withSession(['csrf_token' => 'csrf']);
        $this->withRequest([], [
            'token' => $token,
            'password' => 'nouveau-mot-de-passe',
            'password_confirmation' => 'nouveau-mot-de-passe',
            'csrf_token' => 'csrf',
        ]);

        $this->controller(new FakeMailer())->resetPassword();

        $this->assertSame([], $this->redirects);
        $this->assertSame('auth/reset_password', $this->lastRenderedTemplate());
        $this->assertFalse((bool) $this->lastRenderedData()['values']['tokenValid']);
        $hash = (string) $this->db->fetchField('SELECT mot_de_passe FROM utilisateurs WHERE id = ?', [$userId]);
        $this->assertTrue(password_verify('mot-de-passe-solide', $hash));
    }

    public function testRegisterCreatesUnverifiedAccountAndSendsVerificationLink(): void
    {
        $this->withSession(['csrf_token' => 'csrf']);
        $this->withRequest([], [
            'nom' => 'Ismael',
            'email' => 'nouveau@example.test',
            'password' => 'mot-de-passe-solide',
            'csrf_token' => 'csrf',
        ]);

        $mailer = new FakeMailer();
        $this->controller($mailer)->register();

        $this->assertSame(['/login'], $this->redirects);
        $row = $this->db->fetchRow('SELECT id, email_verifie FROM utilisateurs WHERE email = ?', ['nouveau@example.test']);
        $this->assertNotNull($row);
        $this->assertSame(0, (int) $row['email_verifie']);
        $this->assertCount(1, $mailer->messages);

        $token = $this->extractToken($mailer->messages[0]['body'], 'verifier-email');
        $storedHash = (string) $this->db->fetchField(
            'SELECT token_hash FROM email_verifications WHERE utilisateur_id = ?',
            [(int) $row['id']]
        );
        $this->assertSame(hash('sha256', $token), $storedHash);
        $this->assertAuditAction('auth.registered', (int) $row['id']);
    }

    public function testVerifyEmailMarksAccountVerifiedAndRejectsReplay(): void
    {
        $userId = $this->createUser('ismael@example.test', 'mot-de-passe-solide', 0);
        $token = bin2hex(random_bytes(32));
        $this->db->runQuery(
            "INSERT INTO email_verifications (utilisateur_id, token_hash, expire_le, cree_le)
             VALUES (?, ?, datetime('now', '+1 day'), datetime('now'))",
            [$userId, hash('sha256', $token)]
        );

        $controller = $this->controller(new FakeMailer());
        $controller->verifyEmail($token);

        $this->assertSame('auth/verify_email', $this->lastRenderedTemplate());
        $this->assertNotSame('', $this->lastRenderedData()['notice']);
        $this->assertSame(1, (int) $this->db->fetchField('SELECT email_verifie FROM utilisateurs WHERE id = ?', [$userId]));
        $this->assertNotNull($this->db->fetchField('SELECT utilise_le FROM email_verifications WHERE utilisateur_id = ?', [$userId]));
        $this->assertAuditAction('account.email_verified', $userId);

        $controller->verifyEmail($token);
        $this->assertSame('auth/verify_email', $this->lastRenderedTemplate());
        $this->assertNotSame('', $this->lastRenderedData()['error']);
    }

    public function testLogoutClearsSessionAndAudits(): void
    {
        $userId = $this->createUser('ismael@example.test', 'mot-de-passe-solide');
        $this->withSession([
            'auth.user_id' => $userId,
            'auth.name' => 'Ismael',
            'auth.role' => 'guichetier',
            'csrf_token' => 'csrf',
        ]);
        $this->withRequest([], ['csrf_token' => 'csrf']);

        $this->controller(new FakeMailer())->logout();

        $this->assertSame(['/'], $this->redirects);
        $this->assertNull($this->session->get('auth.user_id'));
        $this->assertAuditAction('auth.logout', $userId);
    }

    private function controller(FakeMailer $mailer): AuthController
    {
        $config = new Config([
            'security' => [
                'password_reset_ttl' => 60,
                'email_verification_ttl' => 24,
            ],
        ]);

        return new AuthController(
            $this->app,
            $this->db,
            $this->session,
            $config,
            $mailer,
            new AuditLog($this->app, $this->db, $this->session)
        );
    }

    private function createUser(string $email, string $password, int $verified = 1): int
    {
        $this->db->runQuery(
            'INSERT INTO utilisateurs (nom, email, mot_de_passe, role, actif, email_verifie)
             VALUES (?, ?, ?, ?, 1, ?)',
            ['Ismael', $email, password_hash($password, PASSWORD_DEFAULT), 'guichetier', $verified]
        );

        return (int) $this->db->lastInsertId();
    }

    private function insertResetToken(int $userId, string $token, string $modifier): void
    {
        $this->db->runQuery(
            "INSERT INTO password_resets (utilisateur_id, token_hash, expire_le, cree_le)
             VALUES (?, ?, datetime('now', ?), datetime('now'))",
            [$userId, hash('sha256', $token), $modifier]
        );
    }

    private function extractToken(string $body, string $path): string
    {
        $this->assertMatchesRegularExpression(
            '#' . preg_quote($path, '#') . '/([a-f0-9]{64})#',
            $body
        );
        preg_match('#' . preg_quote($path, '#') . '/([a-f0-9]{64})#', $body, $matches);
        $token = $matches[1] ?? '';
        $this->assertNotSame('', $token);

        return $token;
    }

    private function assertAuditAction(string $action, ?int $entityId = null): void
    {
        $row = $this->db->fetchRow(
            'SELECT utilisateur_id, action, entite, entite_id FROM audit_logs WHERE action = ? ORDER BY id DESC LIMIT 1',
            [$action]
        );

        $this->assertNotNull($row, 'Missing audit entry for action ' . $action);
        $this->assertSame($action, (string) $row['action']);
        if ($entityId !== null) {
            $this->assertSame($entityId, (int) $row['entite_id']);
        }
    }
}
