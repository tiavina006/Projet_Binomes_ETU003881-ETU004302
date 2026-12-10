<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use Throwable;

/**
 * Append-only journal of security-relevant actions.
 *
 * Audit failures must never break a user flow (for example a login on a
 * database where the migration has not run yet), so writes are best-effort
 * and reported to the PHP error log instead of being re-thrown.
 */
class AuditLog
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

    /**
     * @param array<string,mixed> $details
     */
    public function record(
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        array $details = []
    ): void {
        try {
            $request = $this->app->request();

            $rawUserId = $this->session->get('auth.user_id');
            $userId = is_numeric($rawUserId) ? (int) $rawUserId : null;
            $userName = (string) $this->session->get('auth.name', '');
            $role = (string) $this->session->get('auth.role', '');

            $ip = isset($request->ip) && $request->ip !== '' ? substr($request->ip, 0, 45) : null;
            $userAgent = isset($request->user_agent) && $request->user_agent !== ''
                ? substr($request->user_agent, 0, 255)
                : null;

            $detailsJson = null;
            if ($details !== []) {
                $encoded = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $detailsJson = $encoded === false ? null : $encoded;
            }

            $this->db->runQuery(
                'INSERT INTO audit_logs
                    (utilisateur_id, utilisateur_nom, utilisateur_role, action, entite, entite_id,
                     details, ip, user_agent, cree_le)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, datetime(\'now\'))',
                [
                    $userId,
                    $userName === '' ? null : $userName,
                    $role === '' ? null : $role,
                    $action,
                    $entityType,
                    $entityId,
                    $detailsJson,
                    $ip,
                    $userAgent,
                ]
            );
        } catch (Throwable $e) {
            error_log('AuditLog write failed: ' . $e->getMessage());
        }
    }
}
