<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuditLog;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class CustomerController
{
    /** @var Engine */
    private $app;
    private SimplePdo $db;
    private Session $session;
    private ?AuditLog $auditLog;

    /** @param Engine $app */
    public function __construct(Engine $app, SimplePdo $db, Session $session, ?AuditLog $auditLog = null)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->auditLog = $auditLog;
    }

    public function index(): void
    {
        $customers = $this->db->fetchAll(
            'SELECT id, prenom, nom, telephone, courriel, adresse, cree_le
             FROM clients
             ORDER BY nom ASC, prenom ASC'
        );

        $this->render('customers/index', [
            'title' => "Voyageurs — RideM'lamina",
            'customers' => $customers,
        ]);
    }

    public function show(int|string $id): void
    {
        $id = (int) $id;
        $customer = $this->findCustomerOr404($id);
        if ($customer === null) {
            return;
        }

        $reservations = $this->db->fetchAll(
            'SELECT r.id, r.statut, r.montant_total_centimes, r.notes, r.cree_le,
                    COUNT(lr.id) AS nb_lignes
             FROM reservations r
             LEFT JOIN lignes_reservation lr ON lr.reservation_id = r.id
             WHERE r.client_id = ?
             GROUP BY r.id, r.statut, r.montant_total_centimes, r.notes, r.cree_le
             ORDER BY r.cree_le DESC, r.id DESC',
            [$id]
        );

        $this->render('customers/show', [
            'title' => $customer['prenom'] . ' ' . $customer['nom'] . " — Voyageur",
            'customer' => $customer,
            'reservations' => $reservations,
        ]);
    }

    public function createForm(): void
    {
        $this->render('customers/form', [
            'title' => "Nouveau voyageur — RideM'lamina",
            'mode' => 'create',
            'customer' => $this->emptyCustomer(),
            'errors' => [],
            'formAction' => $this->baseUrl() . 'voyageurs',
        ]);
    }

    public function store(): void
    {
        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->app->redirect($this->baseUrl() . 'voyageurs/nouveau');
            return;
        }

        $customer = $this->customerFromRequest();
        $errors = $this->validate($customer, null);
        if ($errors !== []) {
            $this->render('customers/form', [
                'title' => "Nouveau voyageur — RideM'lamina",
                'mode' => 'create',
                'customer' => $customer,
                'errors' => $errors,
                'formAction' => $this->baseUrl() . 'voyageurs',
            ], 422);
            return;
        }

        $this->db->runQuery(
            'INSERT INTO clients (prenom, nom, telephone, courriel, adresse, cree_le, modifie_le)
             VALUES (?, ?, ?, ?, ?, datetime(\'now\'), datetime(\'now\'))',
            [
                $customer['prenom'],
                $customer['nom'],
                $customer['telephone'],
                $customer['courriel'],
                $customer['adresse'],
            ]
        );

        $this->flash('success', 'Voyageur créé avec succès.');
        $this->app->redirect($this->baseUrl() . 'voyageurs');
    }

    public function editForm(int|string $id): void
    {
        $id = (int) $id;
        $customer = $this->findCustomerOr404($id);
        if ($customer === null) {
            return;
        }

        $this->render('customers/form', [
            'title' => 'Modifier le voyageur — RideM\'lamina',
            'mode' => 'edit',
            'customer' => $customer,
            'errors' => [],
            'formAction' => $this->baseUrl() . 'voyageurs/' . $id,
        ]);
    }

    public function update(int|string $id): void
    {
        $id = (int) $id;
        $existing = $this->findCustomerOr404($id);
        if ($existing === null) {
            return;
        }

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->app->redirect($this->baseUrl() . 'voyageurs/' . $id . '/modifier');
            return;
        }

        $customer = $this->customerFromRequest();
        $customer['id'] = $id;
        $errors = $this->validate($customer, $id);
        if ($errors !== []) {
            $this->render('customers/form', [
                'title' => 'Modifier le voyageur — RideM\'lamina',
                'mode' => 'edit',
                'customer' => $customer,
                'errors' => $errors,
                'formAction' => $this->baseUrl() . 'voyageurs/' . $id,
            ], 422);
            return;
        }

        $this->db->runQuery(
            'UPDATE clients
             SET prenom = ?, nom = ?, telephone = ?, courriel = ?, adresse = ?, modifie_le = datetime(\'now\')
             WHERE id = ?',
            [
                $customer['prenom'],
                $customer['nom'],
                $customer['telephone'],
                $customer['courriel'],
                $customer['adresse'],
                $id,
            ]
        );

        $this->flash('success', 'Voyageur modifié avec succès.');
        $this->app->redirect($this->baseUrl() . 'voyageurs/' . $id);
    }

    public function confirmDelete(int|string $id): void
    {
        $id = (int) $id;
        $customer = $this->findCustomerOr404($id);
        if ($customer === null) {
            return;
        }

        $reservationCount = $this->countReservations($id);

        $this->render('customers/delete', [
            'title' => 'Supprimer le voyageur — RideM\'lamina',
            'customer' => $customer,
            'reservationCount' => $reservationCount,
        ]);
    }

    public function destroy(int|string $id): void
    {
        $id = (int) $id;
        $customer = $this->findCustomerOr404($id);
        if ($customer === null) {
            return;
        }

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->app->redirect($this->baseUrl() . 'voyageurs/' . $id . '/supprimer');
            return;
        }

        $reservationCount = $this->countReservations($id);
        if ($reservationCount > 0) {
            $this->flash('error', 'Suppression impossible : ce voyageur possède des réservations existantes. Supprimez ou réaffectez ses réservations avant de le supprimer.');
            $this->app->redirect($this->baseUrl() . 'voyageurs/' . $id . '/supprimer');
            return;
        }

        try {
            $this->db->runQuery('DELETE FROM clients WHERE id = ?', [$id]);
        } catch (\Throwable $e) {
            $this->flash('error', 'La suppression a échoué. Veuillez réessayer.');
            $this->app->redirect($this->baseUrl() . 'voyageurs/' . $id . '/supprimer');
            return;
        }

        $this->audit('customer.deleted', $id, [
            'prenom' => (string) ($customer['prenom'] ?? ''),
            'nom' => (string) ($customer['nom'] ?? ''),
            'telephone' => (string) ($customer['telephone'] ?? ''),
        ]);

        $this->flash('success', 'Voyageur supprimé avec succès.');
        $this->app->redirect($this->baseUrl() . 'voyageurs');
    }

    /**
     * @return array<string,mixed>|null
     */
    private function findCustomerOr404(int $id): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT id, prenom, nom, telephone, courriel, adresse, cree_le, modifie_le
             FROM clients WHERE id = ?',
            [$id]
        );
        if ($row === null) {
            $this->app->response()->status(404);
            $this->render('auth/not_found', [
                'title' => 'Voyageur introuvable',
                'message' => "Le voyageur demandé n'existe pas ou a été supprimé.",
            ]);
            return null;
        }

        $customer = $row->getData();
        return is_array($customer) ? $customer : null;
    }

    private function countReservations(int $customerId): int
    {
        $count = $this->db->fetchField('SELECT COUNT(*) FROM reservations WHERE client_id = ?', [$customerId]);
        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * @return array<string,string>
     */
    private function customerFromRequest(): array
    {
        $data = $this->app->request()->data;
        return [
            'prenom' => trim((string) ($data['prenom'] ?? '')),
            'nom' => trim((string) ($data['nom'] ?? '')),
            'telephone' => trim((string) ($data['telephone'] ?? '')),
            'courriel' => trim((string) ($data['courriel'] ?? '')),
            'adresse' => trim((string) ($data['adresse'] ?? '')),
        ];
    }

    /**
     * @param array<string,string|int|null> $customer
     * @return array<string,string>
     */
    private function validate(array $customer, ?int $ignoreId): array
    {
        $errors = [];

        $prenom = (string) ($customer['prenom'] ?? '');
        $nom = (string) ($customer['nom'] ?? '');
        $telephone = (string) ($customer['telephone'] ?? '');
        $courriel = (string) ($customer['courriel'] ?? '');

        if ($prenom === '') {
            $errors['prenom'] = 'Le prénom est obligatoire.';
        } elseif (mb_strlen($prenom) > 100) {
            $errors['prenom'] = 'Le prénom ne doit pas dépasser 100 caractères.';
        }

        if ($nom === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($nom) > 100) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        if ($telephone === '') {
            $errors['telephone'] = 'Le téléphone est obligatoire.';
        } elseif (mb_strlen($telephone) > 30) {
            $errors['telephone'] = 'Le téléphone ne doit pas dépasser 30 caractères.';
        } elseif (!preg_match('/^[0-9+() .-]{6,30}$/', $telephone)) {
            $errors['telephone'] = 'Le format du téléphone est invalide.';
        } else {
            $existing = $this->db->fetchRow('SELECT id FROM clients WHERE telephone = ?', [$telephone]);
            if ($existing !== null) {
                $existingId = isset($existing['id']) ? (int) $existing['id'] : 0;
                if ($ignoreId === null || $existingId !== $ignoreId) {
                    $errors['telephone'] = 'Ce numéro de téléphone est déjà utilisé par un autre voyageur.';
                }
            }
        }

        if ($courriel !== '') {
            if (mb_strlen($courriel) > 150) {
                $errors['courriel'] = "L'adresse e-mail ne doit pas dépasser 150 caractères.";
            } elseif (!filter_var($courriel, FILTER_VALIDATE_EMAIL)) {
                $errors['courriel'] = "L'adresse e-mail n'est pas valide.";
            }
        }

        $adresse = (string) ($customer['adresse'] ?? '');
        if (mb_strlen($adresse) > 255) {
            $errors['adresse'] = "L'adresse ne doit pas dépasser 255 caractères.";
        }

        return $errors;
    }

    /**
     * @return array<string,mixed>
     */
    private function emptyCustomer(): array
    {
        return [
            'prenom' => '',
            'nom' => '',
            'telephone' => '',
            'courriel' => '',
            'adresse' => '',
        ];
    }

    private function validCsrf(): bool
    {
        $data = $this->app->request()->data;
        $submitted = (string) ($data['csrf_token'] ?? '');
        $stored = (string) $this->session->get('csrf_token', '');
        return $stored !== '' && hash_equals($stored, $submitted);
    }

    private function flash(string $type, string $message): void
    {
        $this->session->set('flash', ['type' => $type, 'message' => $message]);
    }

    /**
     * @param array<string,mixed> $data
     */
    private function render(string $template, array $data = [], int $status = 200): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }
        $data['auth'] = $this->authViewData();
        $data['csrf_token'] = $this->csrfToken();
        $data['base_url'] = $this->baseUrl();
        $this->app->render($template, $data);
    }

    /**
     * @return array<string,mixed>
     */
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

    private function csrfToken(): string
    {
        $token = (string) $this->session->get('csrf_token', '');
        if ($token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }
        return $token;
    }

    private function baseUrl(): string
    {
        $base = (string) $this->app->get('flight.base_url');
        return rtrim($base, '/') . '/';
    }

    /**
     * @param array<string,mixed> $details
     */
    private function audit(string $action, int $entityId, array $details = []): void
    {
        if ($this->auditLog === null) {
            return;
        }
        $this->auditLog->record($action, 'client', $entityId, $details);
    }
}
