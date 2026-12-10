<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Read-only consultation of the audit journal (administrators only).
 */
class AuditLogController extends BaseController
{
    private SimplePdo $db;

    /** @param Engine $app */
    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        parent::__construct($app, $session);
        $this->db = $db;
    }

    public function index(): void
    {
        $search = $this->queryParam('q');
        $action = $this->queryParam('action');
        $page = max(1, (int) $this->queryParam('page', '1'));
        $perPage = 20;

        $clauses = [];
        $params = [];
        if ($search !== '') {
            $clauses[] = '(action LIKE ? OR entite LIKE ? OR utilisateur_nom LIKE ? OR details LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($action !== '') {
            $clauses[] = 'action = ?';
            $params[] = $action;
        }
        $where = $clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses);

        $total = (int) $this->db->fetchField('SELECT COUNT(*) FROM audit_logs ' . $where, $params);
        $pagination = $this->paginationData($total, $page, $perPage);

        $logs = $this->db->fetchAll(
            'SELECT id, utilisateur_id, utilisateur_nom, utilisateur_role, action, entite, entite_id,
                    details, ip, user_agent, cree_le
             FROM audit_logs
             ' . $where . '
             ORDER BY id DESC
             LIMIT ? OFFSET ?',
            array_merge($params, [$pagination['perPage'], ($pagination['page'] - 1) * $pagination['perPage']])
        );

        $rows = [];
        foreach ($logs as $log) {
            $row = $this->rowToArray($log);
            $decoded = null;
            $rawDetails = $row['details'] ?? null;
            if (is_string($rawDetails) && $rawDetails !== '') {
                $candidate = json_decode($rawDetails, true);
                $decoded = is_array($candidate) ? $candidate : null;
            }
            $row['detailsDecoded'] = $decoded;
            $rows[] = $row;
        }

        $actionRows = $this->db->fetchAll('SELECT DISTINCT action FROM audit_logs ORDER BY action ASC');
        $actions = [];
        foreach ($actionRows as $actionRow) {
            $value = $this->rowToArray($actionRow)['action'] ?? null;
            if (is_string($value) && $value !== '') {
                $actions[] = $value;
            }
        }

        $this->renderPage('audit/index', [
            'title' => "Journal des actions — RideM'lamina",
            'logs' => $rows,
            'actions' => $actions,
            'filters' => ['q' => $search, 'action' => $action],
            'pagination' => $pagination,
            'paginationBase' => $this->baseUrl() . 'journal',
            'paginationQuery' => array_filter(
                ['q' => $search, 'action' => $action],
                static function (string $value): bool {
                    return $value !== '';
                }
            ),
        ]);
    }
}
