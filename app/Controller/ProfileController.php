<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuditLog;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class ProfileController extends BaseController
{
    private SimplePdo $db;
    private ?AuditLog $auditLog;

    /** @param Engine $app */
    public function __construct(Engine $app, SimplePdo $db, Session $session, ?AuditLog $auditLog = null)
    {
        parent::__construct($app, $session);
        $this->db = $db;
        $this->auditLog = $auditLog;
    }

    public function index(): void
    {
        $user = $this->loadCurrentUserOrRedirect();
        if ($user === []) {
            return;
        }

        $this->renderProfile($user);
    }

    public function update(): void
    {
        $user = $this->loadCurrentUserOrRedirect();
        if ($user === []) {
            return;
        }

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo('profil');
            return;
        }

        $nom = $this->postParam('nom');
        $errors = [];
        if ($nom === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($nom) > 100) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        if ($errors !== []) {
            $this->renderProfile($user, $errors, [], [], ['nom' => $nom]);
            return;
        }

        if (!$this->consumeFormToken('profile_info')) {
            $this->flash('error', 'Ce formulaire a déjà été envoyé.');
            $this->redirectTo('profil');
            return;
        }

        // Deliberately update only the name: role/email/password have dedicated
        // flows below, so posting role=administrateur from the profile form is ignored.
        $this->db->runQuery(
            "UPDATE utilisateurs SET nom = ?, modifie_le = datetime('now') WHERE id = ?",
            [$nom, (int) $user['id']]
        );

        $this->session->set('auth.name', $nom);
        $this->audit('profile.updated', (int) $user['id'], ['nom' => $nom]);
        $this->flash('success', 'Vos informations ont été mises à jour.');
        $this->redirectTo('profil');
    }

    public function updateEmail(): void
    {
        $user = $this->loadCurrentUserOrRedirect();
        if ($user === []) {
            return;
        }

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo('profil');
            return;
        }

        $email = strtolower($this->postParam('email'));
        $currentPassword = (string) $this->postParam('current_password');
        $errors = [];

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "L'adresse e-mail n'est pas valide.";
        } elseif (mb_strlen($email) > 150) {
            $errors['email'] = "L'adresse e-mail ne doit pas dépasser 150 caractères.";
        } else {
            $existing = $this->db->fetchField(
                'SELECT id FROM utilisateurs WHERE lower(email) = lower(?)',
                [$email]
            );
            if ($existing !== false && (int) $existing !== (int) $user['id']) {
                $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
            }
        }

        // Additional verification for a sensitive change: confirm the current password.
        if ($currentPassword === '') {
            $errors['current_password'] = 'Saisissez votre mot de passe actuel pour confirmer le changement.';
        } elseif (!password_verify($currentPassword, (string) $user['mot_de_passe'])) {
            $errors['current_password'] = 'Le mot de passe actuel est incorrect.';
        }

        if ($errors !== []) {
            $this->renderProfile($user, [], $errors, [], ['email' => $email]);
            return;
        }

        if (!$this->consumeFormToken('profile_email')) {
            $this->flash('error', 'Ce formulaire a déjà été envoyé.');
            $this->redirectTo('profil');
            return;
        }

        $emailChanged = strcasecmp($email, (string) ($user['email'] ?? '')) !== 0;

        if (!$emailChanged) {
            $this->flash('success', 'Votre adresse e-mail est inchangée.');
            $this->redirectTo('profil');
            return;
        }

        $this->db->runQuery(
            "UPDATE utilisateurs
             SET email = ?, email_verifie = 0, email_verifie_le = NULL, modifie_le = datetime('now')
             WHERE id = ?",
            [$email, (int) $user['id']]
        );

        $this->audit('account.email_changed', (int) $user['id'], [
            'ancien_email' => (string) ($user['email'] ?? ''),
            'nouvel_email' => $email,
        ]);

        $this->flash('success', 'Votre adresse e-mail a été mise à jour. Elle doit maintenant être vérifiée à nouveau.');
        $this->redirectTo('profil');
    }

    public function updatePassword(): void
    {
        $user = $this->loadCurrentUserOrRedirect();
        if ($user === []) {
            return;
        }

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo('profil');
            return;
        }

        $currentPassword = (string) $this->postParam('current_password');
        $newPassword = (string) $this->postParam('new_password');
        $confirmation = (string) $this->postParam('new_password_confirmation');
        $errors = [];

        if ($currentPassword === '') {
            $errors['current_password'] = 'Le mot de passe actuel est obligatoire.';
        } elseif (!password_verify($currentPassword, (string) $user['mot_de_passe'])) {
            $errors['current_password'] = 'Le mot de passe actuel est incorrect.';
        }

        if (strlen($newPassword) < 10) {
            $errors['new_password'] = 'Le nouveau mot de passe doit contenir au moins 10 caractères.';
        } elseif (strlen($newPassword) > 200) {
            $errors['new_password'] = 'Le nouveau mot de passe ne doit pas dépasser 200 caractères.';
        } elseif ($currentPassword !== '' && hash_equals($currentPassword, $newPassword)) {
            $errors['new_password'] = "Le nouveau mot de passe doit être différent de l'ancien.";
        }

        if ($confirmation !== $newPassword) {
            $errors['new_password_confirmation'] = 'La confirmation ne correspond pas au nouveau mot de passe.';
        }

        if ($errors !== []) {
            $this->renderProfile($user, [], [], $errors);
            return;
        }

        if (!$this->consumeFormToken('profile_password')) {
            $this->flash('error', 'Ce formulaire a déjà été envoyé.');
            $this->redirectTo('profil');
            return;
        }

        $this->db->runQuery(
            "UPDATE utilisateurs SET mot_de_passe = ?, modifie_le = datetime('now') WHERE id = ?",
            [password_hash($newPassword, PASSWORD_DEFAULT), (int) $user['id']]
        );

        // Privilege-adjacent change: rotate the session id, then keep the user logged in.
        $this->session->regenerate(true);

        $this->audit('account.password_changed', (int) $user['id']);
        $this->flash('success', 'Votre mot de passe a été modifié.');
        $this->redirectTo('profil');
    }

    /**
     * @param array<string,mixed> $user
     * @param array<string,string> $infoErrors
     * @param array<string,string> $emailErrors
     * @param array<string,string> $passwordErrors
     * @param array<string,string> $values
     */
    private function renderProfile(
        array $user,
        array $infoErrors = [],
        array $emailErrors = [],
        array $passwordErrors = [],
        array $values = []
    ): void {
        $userId = (int) ($user['id'] ?? 0);
        $publicUser = $user;
        unset($publicUser['mot_de_passe']);

        $this->renderPage('profile/index', [
            'title' => "Mon profil — RideM'lamina",
            'user' => $publicUser,
            'infoErrors' => $infoErrors,
            'emailErrors' => $emailErrors,
            'passwordErrors' => $passwordErrors,
            'values' => $values,
            'infoFormToken' => $this->issueFormToken('profile_info'),
            'emailFormToken' => $this->issueFormToken('profile_email'),
            'passwordFormToken' => $this->issueFormToken('profile_password'),
            'userId' => $userId,
        ]);
    }

    /**
     * @return array<string,mixed>
     */
    private function loadCurrentUserOrRedirect(): array
    {
        $userId = (int) $this->session->get('auth.user_id', 0);
        if ($userId <= 0) {
            $this->flash('error', 'Veuillez vous connecter pour accéder à votre profil.');
            $this->redirectTo('login');
            return [];
        }

        $row = $this->db->fetchRow(
            'SELECT id, nom, email, mot_de_passe, role, actif, email_verifie, email_verifie_le, cree_le, modifie_le
             FROM utilisateurs WHERE id = ?',
            [$userId]
        );
        $user = $this->rowToArray($row);

        if ($user === [] || (int) ($user['actif'] ?? 0) !== 1) {
            $this->session->delete('auth.user_id');
            $this->session->delete('auth.name');
            $this->session->delete('auth.role');
            $this->session->delete('auth.login_at');
            $this->flash('error', 'Votre compte est introuvable ou désactivé.');
            $this->redirectTo('login');
            return [];
        }

        return $user;
    }

    /**
     * @param array<string,mixed> $details
     */
    private function audit(string $action, int $entityId, array $details = []): void
    {
        if ($this->auditLog === null) {
            return;
        }
        $this->auditLog->record($action, 'utilisateur', $entityId, $details);
    }
}
