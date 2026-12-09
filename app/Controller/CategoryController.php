<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuditLog;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class CategoryController extends BaseController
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
        $search = $this->queryParam('q');
        $sort = $this->queryParam('sort', 'nom');
        $dir = strtolower($this->queryParam('dir', 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $page = max(1, (int) $this->queryParam('page', '1'));
        $perPage = 10;

        $allowedSorts = [
            'nom' => 'c.nom',
            'nb_trajets' => 'nb_trajets',
            'cree_le' => 'c.cree_le',
        ];
        $sortSql = $allowedSorts[$sort] ?? $allowedSorts['nom'];

        $where = '';
        $params = [];
        if ($search !== '') {
            $where = 'WHERE c.nom LIKE ? OR c.description LIKE ?';
            $like = '%' . $search . '%';
            $params = [$like, $like];
        }

        $total = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM categories c ' . $where,
            $params
        );
        $pagination = $this->paginationData($total, $page, $perPage);

        $rows = $this->db->fetchAll(
            'SELECT c.id, c.nom, c.description, c.cree_le, c.modifie_le,
                    COUNT(t.id) AS nb_trajets
             FROM categories c
             LEFT JOIN trajets t ON t.categorie_id = c.id
             ' . $where . '
             GROUP BY c.id, c.nom, c.description, c.cree_le, c.modifie_le
             ORDER BY ' . $sortSql . ' ' . $dir . ', c.id ASC
             LIMIT ? OFFSET ?',
            array_merge($params, [$pagination['perPage'], ($pagination['page'] - 1) * $pagination['perPage']])
        );

        $this->renderPage('categories/index', [
            'title' => "Catégories — RideM'lamina",
            'categories' => $rows,
            'filters' => ['q' => $search],
            'sort' => $sort,
            'dir' => strtolower($dir),
            'pagination' => $pagination,
        ]);
    }

    public function createForm(): void
    {
        $this->renderForm('create', $this->emptyCategory(), [], 'category_create');
    }

    public function store(): void
    {
        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo('categories/nouveau');
            return;
        }

        $category = $this->categoryFromRequest();
        $errors = $this->validate($category, null);
        if ($errors !== []) {
            $this->renderForm('create', $category, $errors, 'category_create');
            return;
        }

        if (!$this->consumeFormToken('category_create')) {
            $this->flash('error', 'Ce formulaire a déjà été envoyé. Vérifiez la liste avant de recommencer.');
            $this->redirectTo('categories');
            return;
        }

        $this->db->runQuery(
            "INSERT INTO categories (nom, description, cree_le, modifie_le)
             VALUES (?, ?, datetime('now'), datetime('now'))",
            [$category['nom'], $category['description']]
        );

        $this->flash('success', 'Catégorie créée avec succès.');
        $this->redirectTo('categories');
    }

    public function editForm(int|string $id): void
    {
        $category = $this->findCategoryOr404((int) $id);
        if ($category === []) {
            return;
        }

        $this->renderForm('edit', $category, [], 'category_edit_' . (int) $id);
    }

    public function update(int|string $id): void
    {
        $id = (int) $id;
        $existing = $this->findCategoryOr404($id);
        if ($existing === []) {
            return;
        }

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo('categories/' . $id . '/modifier');
            return;
        }

        $category = $this->categoryFromRequest();
        $category['id'] = $id;
        $errors = $this->validate($category, $id);
        if ($errors !== []) {
            $this->renderForm('edit', $category, $errors, 'category_edit_' . $id);
            return;
        }

        if (!$this->consumeFormToken('category_edit_' . $id)) {
            $this->flash('error', 'Ce formulaire a déjà été envoyé. Vérifiez la liste avant de recommencer.');
            $this->redirectTo('categories');
            return;
        }

        $this->db->runQuery(
            "UPDATE categories SET nom = ?, description = ?, modifie_le = datetime('now') WHERE id = ?",
            [$category['nom'], $category['description'], $id]
        );

        $this->flash('success', 'Catégorie modifiée avec succès.');
        $this->redirectTo('categories');
    }

    public function confirmDelete(int|string $id): void
    {
        $id = (int) $id;
        $category = $this->findCategoryOr404($id);
        if ($category === []) {
            return;
        }

        $tripCount = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM trajets WHERE categorie_id = ?',
            [$id]
        );

        $this->renderPage('categories/delete', [
            'title' => "Supprimer la catégorie — RideM'lamina",
            'category' => $category,
            'tripCount' => $tripCount,
            'formToken' => $this->issueFormToken('category_delete_' . $id),
        ]);
    }

    public function destroy(int|string $id): void
    {
        $id = (int) $id;
        $category = $this->findCategoryOr404($id);
        if ($category === []) {
            return;
        }

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo('categories/' . $id . '/supprimer');
            return;
        }

        $tripCount = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM trajets WHERE categorie_id = ?',
            [$id]
        );
        if ($tripCount > 0) {
            $this->flash('error', 'Suppression impossible : cette catégorie contient des trajets. Reaffectez ou supprimez ces trajets avant de recommencer.');
            $this->redirectTo('categories/' . $id . '/supprimer');
            return;
        }

        if (!$this->consumeFormToken('category_delete_' . $id)) {
            $this->flash('error', 'Ce formulaire a déjà été envoyé.');
            $this->redirectTo('categories');
            return;
        }

        try {
            $this->db->runQuery('DELETE FROM categories WHERE id = ?', [$id]);
        } catch (\Throwable $e) {
            $this->flash('error', 'La suppression a échoué. Veuillez réessayer.');
            $this->redirectTo('categories/' . $id . '/supprimer');
            return;
        }

        $this->audit('category.deleted', $id, ['nom' => (string) ($category['nom'] ?? '')]);

        $this->flash('success', 'Catégorie supprimée avec succès.');
        $this->redirectTo('categories');
    }

    /**
     * @param array<string,mixed> $details
     */
    private function audit(string $action, int $entityId, array $details = []): void
    {
        if ($this->auditLog === null) {
            return;
        }
        $this->auditLog->record($action, 'categorie', $entityId, $details);
    }

    /**
     * @param array<string,mixed> $category
     * @param array<string,string> $errors
     */
    private function renderForm(string $mode, array $category, array $errors, string $tokenForm): void
    {
        $isEdit = $mode === 'edit';
        $id = (int) ($category['id'] ?? 0);

        $this->renderPage('categories/form', [
            'title' => $isEdit ? "Modifier la catégorie — RideM'lamina" : "Nouvelle catégorie — RideM'lamina",
            'mode' => $mode,
            'category' => $category,
            'errors' => $errors,
            'formAction' => $isEdit ? $this->baseUrl() . 'categories/' . $id : $this->baseUrl() . 'categories',
            'formToken' => $this->issueFormToken($tokenForm),
        ]);
    }

    /**
     * @return array<string,mixed>
     */
    private function findCategoryOr404(int $id): array
    {
        $row = $this->db->fetchRow(
            'SELECT id, nom, description, cree_le, modifie_le FROM categories WHERE id = ?',
            [$id]
        );
        return $this->rowOr404($row, "La catégorie demandée n'existe pas ou a été supprimée.");
    }

    /**
     * @return array<string,string>
     */
    private function categoryFromRequest(): array
    {
        return [
            'nom' => $this->postParam('nom'),
            'description' => $this->postParam('description'),
        ];
    }

    /**
     * @param array<string,mixed> $category
     * @return array<string,string>
     */
    private function validate(array $category, ?int $ignoreId): array
    {
        $errors = [];
        $nom = (string) ($category['nom'] ?? '');
        $description = (string) ($category['description'] ?? '');

        if ($nom === '') {
            $errors['nom'] = 'Le nom de la catégorie est obligatoire.';
        } elseif (mb_strlen($nom) > 100) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 100 caractères.';
        } else {
            $existing = $this->db->fetchField(
                'SELECT id FROM categories WHERE lower(nom) = lower(?)',
                [$nom]
            );
            if ($existing !== false && (int) $existing !== (int) $ignoreId) {
                $errors['nom'] = 'Ce nom de catégorie est déjà utilisé.';
            }
        }

        if (mb_strlen($description) > 500) {
            $errors['description'] = 'La description ne doit pas dépasser 500 caractères.';
        }

        return $errors;
    }

    /**
     * @return array<string,mixed>
     */
    private function emptyCategory(): array
    {
        return [
            'nom' => '',
            'description' => '',
        ];
    }
}
