<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProfileController;
use Tests\Support\AppTestCase;

class ProfileControllerTest extends AppTestCase
{
    /** @var int */
    private $userId;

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
            )"
        );

        $this->db->runQuery(
            'INSERT INTO utilisateurs (nom, email, mot_de_passe, role, actif) VALUES (?, ?, ?, ?, 1)',
            ['Ismael', 'ismael@example.test', password_hash('ancien-mot-de-passe', PASSWORD_DEFAULT), 'gestionnaire']
        );
        $this->userId = (int) $this->db->fetchField('SELECT MAX(id) FROM utilisateurs');
    }

    public function testUnauthenticatedUserIsRedirectedToLogin(): void
    {
        $controller = new ProfileController($this->app, $this->db, $this->session);
        $controller->index();

        $this->assertSame(['/login'], $this->redirects);
    }

    public function testUpdateNameIgnoresPostedRole(): void
    {
        $this->withSession([
            'auth.user_id' => $this->userId,
            'csrf_token' => 'csrf',
            'form_tokens' => ['profile_info' => 'token'],
        ]);
        $this->withRequest([], [
            'nom' => 'Ismael Modifié',
            'role' => 'administrateur',
            'csrf_token' => 'csrf',
            'form_token' => 'token',
        ]);

        $controller = new ProfileController($this->app, $this->db, $this->session);
        $controller->update();

        $this->assertSame(['/profil'], $this->redirects);
        $this->assertSame('Ismael Modifié', (string) $this->db->fetchField('SELECT nom FROM utilisateurs WHERE id = ?', [$this->userId]));
        $this->assertSame('gestionnaire', (string) $this->db->fetchField('SELECT role FROM utilisateurs WHERE id = ?', [$this->userId]));
        $this->assertSame('Ismael Modifié', $this->session->get('auth.name'));
    }

    public function testPasswordChangeRequiresCorrectCurrentPassword(): void
    {
        $this->withSession([
            'auth.user_id' => $this->userId,
            'csrf_token' => 'csrf',
            'form_tokens' => ['profile_password' => 'token'],
        ]);
        $this->withRequest([], [
            'current_password' => 'mauvais-mot-de-passe',
            'new_password' => 'nouveau-mot-de-passe',
            'new_password_confirmation' => 'nouveau-mot-de-passe',
            'csrf_token' => 'csrf',
            'form_token' => 'token',
        ]);

        $controller = new ProfileController($this->app, $this->db, $this->session);
        $controller->updatePassword();

        $this->assertSame([], $this->redirects);
        $data = $this->lastRenderedData();
        $this->assertSame('profile/index', $this->lastRenderedTemplate());
        $this->assertArrayHasKey('current_password', $data['passwordErrors']);
    }

    public function testPasswordChangeUpdatesHashWhenCurrentPasswordMatches(): void
    {
        $this->withSession([
            'auth.user_id' => $this->userId,
            'csrf_token' => 'csrf',
            'form_tokens' => ['profile_password' => 'token'],
        ]);
        $this->withRequest([], [
            'current_password' => 'ancien-mot-de-passe',
            'new_password' => 'nouveau-mot-de-passe',
            'new_password_confirmation' => 'nouveau-mot-de-passe',
            'csrf_token' => 'csrf',
            'form_token' => 'token',
        ]);

        $controller = new ProfileController($this->app, $this->db, $this->session);
        $controller->updatePassword();

        $this->assertSame(['/profil'], $this->redirects);
        $hash = (string) $this->db->fetchField('SELECT mot_de_passe FROM utilisateurs WHERE id = ?', [$this->userId]);
        $this->assertTrue(password_verify('nouveau-mot-de-passe', $hash));
        $this->assertFalse(password_verify('ancien-mot-de-passe', $hash));
    }

    public function testEmailChangeRequiresCurrentPassword(): void
    {
        $this->withSession([
            'auth.user_id' => $this->userId,
            'csrf_token' => 'csrf',
            'form_tokens' => ['profile_email' => 'token'],
        ]);
        $this->withRequest([], [
            'email' => 'nouveau@example.test',
            'current_password' => 'mauvais-mot-de-passe',
            'csrf_token' => 'csrf',
            'form_token' => 'token',
        ]);

        $controller = new ProfileController($this->app, $this->db, $this->session);
        $controller->updateEmail();

        $this->assertSame([], $this->redirects);
        $data = $this->lastRenderedData();
        $this->assertArrayHasKey('current_password', $data['emailErrors']);
        $this->assertSame('ismael@example.test', (string) $this->db->fetchField('SELECT email FROM utilisateurs WHERE id = ?', [$this->userId]));
    }

    public function testEmailChangeMarksAddressAsUnverified(): void
    {
        $this->db->runQuery(
            "UPDATE utilisateurs SET email_verifie = 1, email_verifie_le = datetime('now') WHERE id = ?",
            [$this->userId]
        );

        $this->withSession([
            'auth.user_id' => $this->userId,
            'csrf_token' => 'csrf',
            'form_tokens' => ['profile_email' => 'token'],
        ]);
        $this->withRequest([], [
            'email' => 'nouveau@example.test',
            'current_password' => 'ancien-mot-de-passe',
            'csrf_token' => 'csrf',
            'form_token' => 'token',
        ]);

        $controller = new ProfileController($this->app, $this->db, $this->session);
        $controller->updateEmail();

        $this->assertSame(['/profil'], $this->redirects);
        $row = $this->db->fetchRow(
            'SELECT email, email_verifie, email_verifie_le FROM utilisateurs WHERE id = ?',
            [$this->userId]
        );
        $this->assertNotNull($row);
        $this->assertSame('nouveau@example.test', (string) $row['email']);
        $this->assertSame(0, (int) $row['email_verifie']);
        $this->assertNull($row['email_verifie_le']);
    }

    public function testDeactivatedUserLosesSession(): void
    {
        $this->db->runQuery('UPDATE utilisateurs SET actif = 0 WHERE id = ?', [$this->userId]);
        $this->withSession(['auth.user_id' => $this->userId]);

        $controller = new ProfileController($this->app, $this->db, $this->session);
        $controller->index();

        $this->assertSame(['/login'], $this->redirects);
        $this->assertNull($this->session->get('auth.user_id'));
    }
}
