<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuditLog;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AccountController extends BaseController
{
    private const ROLES = ['guichetier', 'gestionnaire', 'administrateur'];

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
        $search = $this->queryParam('q');
        $role = $this->queryParam('role');
        if (!in_array($role, self::ROLES, true)) {
            $role = '';
        }
        $actif = $this->queryParam('actif');
        if (!in_array($actif, ['0', '1'], true)) {
            $actif = '';
        }

        $sort = $this->queryParam('sort', 'nom');
        $dir = strtolower($this->queryParam('dir', 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $page = max(1, (int) $this->queryParam('page', '1'));
        $perPage = 12;

        $allowedSorts = [
            'nom' => 'nom',
            'email' => 'email',
            'role' => 'role',
            'actif' => 'actif',
            'cree_le' => 'cree_le',
        ];
        $sortSql = $allowedSorts[$sort] ?? $allowedSorts['nom'];

        $clauses = [];
        $params = [];
        if ($search !== '') {
            $clauses[] = '(nom LIKE ? OR email LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($role !== '') {
            $clauses[] = 'role = ?';
            $params[] = $role;
        }
        if ($actif !== '') {
            $clauses[] = 'actif = ?';
            $params[] = (int) $actif;
        }
        $where = $clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses);

        $total = (int) $this->db->fetchField('SELECT COUNT(*) FROM utilisateurs ' . $where, $params);
        $pagination = $this->paginationData($total, $page, $perPage);

        $users = $this->db->fetchAll(
            'SELECT id, nom, email, role, actif, cree_le, modifie_le
             FROM utilisateurs
             ' . $where . '
             ORDER BY ' . $sortSql . ' ' . $dir . ', id ASC
             LIMIT ? OFFSET ?',
            array_merge($params, [$pagination['perPage'], ($pagination['page'] - 1) * $pagination['perPage']])
        );

        $rows = [];
        foreach ($users as $user) {
            $row = $this->rowToArray($user);
            $id = (int) ($row['id'] ?? 0);
            $row['roleFormToken'] = $this->issueFormToken('account_role_' . $id);
            $row['statusFormToken'] = $this->issueFormToken('account_status_' . $id);
            $rows[] = $row;
        }

        $this->renderPage('accounts/index', [
            'title' => "Comptes — RideM'lamina",
            'users' => $rows,
            'roles' => self::ROLES,
            'filters' => ['q' => $search, 'role' => $role, 'actif' => $actif],
            'sort' => $sort,
            'dir' => strtolower($dir),
            'pagination' => $pagination,
            'currentUserId' => (int) $this->session->get('auth.user_id', 0),
        ]);
    }

    public function updateRole(int|string $id): void
    {
        $id = (int) $id;
        $account = $this->findAccountOr404($id);
        if ($account === []) {
            return;
        }

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo('comptes');
            return;
        }

        $role = $this->postParam('role');
        if (!in_array($role, self::ROLES, true)) {
            $this->flash('error', 'Le rôle sélectionné est invalide.');
            $this->redirectTo('comptes');
            return;
        }

        $currentUserId = (int) $this->session->get('auth.user_id', 0);
        if ($id === $currentUserId) {
            $this->flash('error', 'Vous ne pouvez pas modifier votre propre rôle.');
            $this->redirectTo('comptes');
            return;
        }

        if (!$this->consumeFormToken('account_role_' . $id)) {
            $this->flash('error', 'Ce formulaire a déjà été envoyé.');
            $this->redirectTo('comptes');
            return;
        }

        $this->db->runQuery(
            "UPDATE utilisateurs SET role = ?, modifie_le = datetime('now') WHERE id = ?",
            [$role, $id]
        );

        $this->audit('account.role_changed', $id, [
            'email' => (string) ($account['email'] ?? ''),
            'ancien_role' => (string) ($account['role'] ?? ''),
            'nouveau_role' => $role,
        ]);

        $this->flash('success', 'Le rôle de ' . $account['nom'] . ' a été mis à jour.');
        $this->redirectTo('comptes');
    }

    public function toggleStatus(int|string $id): void
    {
        $id = (int) $id;
        $account = $this->findAccountOr404($id);
        if ($account === []) {
            return;
        }

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo('comptes');
            return;
        }

        $currentUserId = (int) $this->session->get('auth.user_id', 0);
        if ($id === $currentUserId) {
            $this->flash('error', 'Vous ne pouvez pas désactiver votre propre compte.');
            $this->redirectTo('comptes');
            return;
        }

        if (!$this->consumeFormToken('account_status_' . $id)) {
            $this->flash('error', 'Ce formulaire a déjà été envoyé.');
            $this->redirectTo('comptes');
            return;
        }

        $isActive = (int) ($account['actif'] ?? 0) === 1;
        $newStatus = $isActive ? 0 : 1;
        $this->db->runQuery(
            "UPDATE utilisateurs SET actif = ?, modifie_le = datetime('now') WHERE id = ?",
            [$newStatus, $id]
        );

        $this->audit($newStatus === 1 ? 'account.activated' : 'account.deactivated', $id, [
            'email' => (string) ($account['email'] ?? ''),
            'actif' => $newStatus,
        ]);

        $this->flash(
            'success',
            $isActive
                ? 'Le compte de ' . $account['nom'] . ' a été désactivé.'
                : 'Le compte de ' . $account['nom'] . ' a été réactivé.'
        );
        $this->redirectTo('comptes');
    }

    /**
     * @return array<string,mixed>
     */
    private function findAccountOr404(int $id): array
    {
        $row = $this->db->fetchRow(
            'SELECT id, nom, email, role, actif, cree_le, modifie_le
             FROM utilisateurs WHERE id = ?',
            [$id]
        );

        return $this->rowOr404($row, "Le compte demandé n'existe pas.");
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
