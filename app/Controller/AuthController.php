<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AuthController
{
    /** @var Engine */
    private $app;

    private SimplePdo $db;
    private Session $session;

    /** @param Engine $app */
    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    public function registerForm(): void
    {
        if ($this->session->get('auth.user_id') !== null) {
            $this->app->redirect($this->app->get('flight.base_url') ?: '/');
            return;
        }
        $this->renderAuth('auth/register', 'Inscription');
    }

    public function register(): void
    {
        $request = $this->app->request();
        $nom = trim((string) $request->data['nom']);
        $email = strtolower(trim((string) $request->data['email']));
        $password = (string) $request->data['password'];

        if (!$this->validCsrf((string) $request->data['csrf_token'])) {
            $this->renderAuth('auth/register', 'Inscription', 'Votre session a expiré. Veuillez réessayer.', ['nom' => $nom, 'email' => $email]);
            return;
        }

        if ($nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10) {
            $this->renderAuth('auth/register', 'Inscription', 'Veuillez saisir un nom, un e-mail valide et un mot de passe de 10 caractères minimum.', ['nom' => $nom, 'email' => $email]);
            return;
        }

        $exists = $this->db->fetchRow('SELECT id FROM utilisateurs WHERE email = ?', [$email]);
        if ($exists !== null) {
            $this->renderAuth('auth/register', 'Inscription', 'Cet e-mail est déjà utilisé.', ['nom' => $nom, 'email' => $email]);
            return;
        }

        $this->db->runQuery(
            'INSERT INTO utilisateurs (nom, email, mot_de_passe, role, actif) VALUES (?, ?, ?, ?, 1)',
            [$nom, $email, password_hash($password, PASSWORD_DEFAULT), 'guichetier']
        );

        $this->session->set('flash', ['type' => 'success', 'message' => 'Inscription réussie. Vous pouvez vous connecter.']);
        $this->app->redirect($this->baseUrl() . 'login');
    }

    public function loginForm(): void
    {
        if ($this->session->get('auth.user_id') !== null) {
            $this->app->redirect($this->baseUrl());
            return;
        }
        $this->renderAuth('auth/login', 'Connexion');
    }

    public function login(): void
    {
        $request = $this->app->request();
        $email = strtolower(trim((string) $request->data['email']));
        $password = (string) $request->data['password'];

        if (!$this->validCsrf((string) $request->data['csrf_token'])) {
            $this->renderAuth('auth/login', 'Connexion', 'Votre session a expiré. Veuillez réessayer.', ['email' => $email]);
            return;
        }

        $key = 'login_attempts:' . hash('sha256', $email);
        $attempts = (int) $this->session->get($key, 0);
        if ($attempts >= 5) {
            $this->renderAuth('auth/login', 'Connexion', 'Identifiants invalides.', ['email' => $email]);
            return;
        }

        $user = $this->db->fetchRow(
            'SELECT id, nom, email, mot_de_passe, role, actif FROM utilisateurs WHERE email = ? LIMIT 1',
            [$email]
        );
        $valid = $user !== null && (int) $user['actif'] === 1 && password_verify($password, (string) $user['mot_de_passe']);

        if (!$valid) {
            $this->session->set($key, $attempts + 1);
            $this->renderAuth('auth/login', 'Connexion', 'Identifiants invalides.', ['email' => $email]);
            return;
        }

        $this->session->delete($key);
        $this->session->regenerate(true);
        $this->session->set('auth.user_id', (int) $user['id']);
        $this->session->set('auth.name', (string) $user['nom']);
        $this->session->set('auth.role', (string) $user['role']);
        $this->session->set('auth.login_at', time());
        $this->session->set('flash', ['type' => 'success', 'message' => 'Connexion réussie.']);
        $this->app->redirect($this->baseUrl());
    }

    public function logout(): void
    {
        $request = $this->app->request();
        if (!$this->validCsrf((string) $request->data['csrf_token'])) {
            $this->session->set('flash', ['type' => 'error', 'message' => 'Impossible de terminer la déconnexion.']);
            $this->app->redirect($this->baseUrl());
            return;
        }
        $id = $this->session->id();
        if ($id !== null) {
            $this->session->destroy($id);
        }
        $this->app->redirect($this->baseUrl());
    }

    public function forbidden(): void
    {
        $this->app->response()->status(403);
        $this->app->render('auth/forbidden', ['title' => 'Accès refusé']);
    }

    /** @param array<string,string> $values */
    private function renderAuth(string $template, string $title, string $error = '', array $values = []): void
    {
        $token = (string) $this->session->get('csrf_token', '');
        if ($token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }
        $this->app->render($template, [
            'title' => $title,
            'error' => $error,
            'values' => $values,
            'csrf_token' => $token,
            'auth' => $this->authViewData(),
        ]);
    }

    private function validCsrf(string $submitted): bool
    {
        $stored = (string) $this->session->get('csrf_token', '');
        return $stored !== '' && hash_equals($stored, $submitted);
    }

    /** @return array<string,mixed> */
    private function authViewData(): array
    {
        $userId = $this->session->get('auth.user_id');
        if ($userId === null) {
            return ['authenticated' => false];
        }
        return [
            'authenticated' => true,
            'name' => (string) $this->session->get('auth.name', ''),
            'role' => (string) $this->session->get('auth.role', ''),
        ];
    }

    private function baseUrl(): string
    {
        $base = (string) $this->app->get('flight.base_url');
        return rtrim($base, '/') . '/';
    }
}
