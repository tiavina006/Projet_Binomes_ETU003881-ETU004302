<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * @property int         $id
 * @property string      $prenom
 * @property string      $nom
 * @property string      $telephone
 * @property string|null $courriel
 * @property string|null $adresse
 * @property string|null $cree_le
 * @property string|null $modifie_le
 * @property string|null $deleted_at
 */
class Client extends ActiveRecord
{
    /** @var SimplePdo */
    private $db;

    /**
     * @param mixed $databaseConnection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'clients');
        $this->db = $databaseConnection;
    }

    /**
     * @return array{0:string,1:array<int,mixed>}
     */
    private function buildWhere(string $search, string $contact, string $adresse, bool $includeDeleted = false): array
    {
        $clauses = [];
        $params = [];

        if (!$includeDeleted) {
            $clauses[] = 'deleted_at IS NULL';
        }

        if ($search !== '') {
            $clauses[] = '(prenom LIKE ? OR nom LIKE ? OR telephone LIKE ? OR courriel LIKE ? OR adresse LIKE ?)';
            $like = '%' . $search . '%';
            $params = array_merge($params, [$like, $like, $like, $like, $like]);
        }
        if ($contact === 'avec') {
            $clauses[] = "TRIM(COALESCE(courriel, '')) <> ''";
        } elseif ($contact === 'sans') {
            $clauses[] = "TRIM(COALESCE(courriel, '')) = ''";
        }
        if ($adresse === 'avec') {
            $clauses[] = "TRIM(COALESCE(adresse, '')) <> ''";
        } elseif ($adresse === 'sans') {
            $clauses[] = "TRIM(COALESCE(adresse, '')) = ''";
        }

        $where = $clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses);
        return [$where, $params];
    }

    public function compter(string $search = '', string $contact = '', string $adresse = ''): int
    {
        [$where, $params] = $this->buildWhere($search, $contact, $adresse, false);
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM clients ' . $where, $params);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function lister(string $search, string $contact, string $adresse, string $sort, string $dir, int $limit, int $offset): array
    {
        [$where, $params] = $this->buildWhere($search, $contact, $adresse, false);
        $rows = $this->db->fetchAll(
            'SELECT id, prenom, nom, telephone, courriel, adresse, cree_le
             FROM clients
             ' . $where . '
             ORDER BY ' . $sort . ' ' . $dir . ', id ASC
             LIMIT ? OFFSET ?',
            array_merge($params, [$limit, $offset])
        );

        return array_map(fn ($row): array => $this->rowToArray($row), $rows);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function trouver(int $id, bool $includeDeleted = false): ?array
    {
        $where = $includeDeleted ? 'WHERE id = ?' : 'WHERE id = ? AND deleted_at IS NULL';
        $row = $this->db->fetchRow(
            'SELECT id, prenom, nom, telephone, courriel, adresse, cree_le, modifie_le, deleted_at
             FROM clients ' . $where,
            [$id]
        );

        return $row === null ? null : $this->rowToArray($row);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function reservationsPourClient(int $clientId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT r.id, r.statut, r.montant_total_centimes, r.notes, r.cree_le,
                    COUNT(lr.id) AS nb_lignes
             FROM reservations r
             LEFT JOIN lignes_reservation lr ON lr.reservation_id = r.id
             WHERE r.client_id = ? AND r.deleted_at IS NULL
             GROUP BY r.id, r.statut, r.montant_total_centimes, r.notes, r.cree_le
             ORDER BY r.cree_le DESC, r.id DESC',
            [$clientId]
        );

        return array_map(fn ($row): array => $this->rowToArray($row), $rows);
    }

    /**
     * @param array<string,string> $data
     */
    public function creer(array $data): int
    {
        $this->db->runQuery(
            "INSERT INTO clients (prenom, nom, telephone, courriel, adresse, cree_le, modifie_le)
             VALUES (?, ?, ?, ?, ?, datetime('now'), datetime('now'))",
            [
                $data['prenom'],
                $data['nom'],
                $data['telephone'],
                $data['courriel'],
                $data['adresse'],
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string,string> $data
     */
    public function modifier(int $id, array $data): bool
    {
        $stmt = $this->db->runQuery(
            "UPDATE clients
             SET prenom = ?, nom = ?, telephone = ?, courriel = ?, adresse = ?, modifie_le = datetime('now')
             WHERE id = ?",
            [
                $data['prenom'],
                $data['nom'],
                $data['telephone'],
                $data['courriel'],
                $data['adresse'],
                $id,
            ]
        );

        return $stmt->rowCount() > 0;
    }

    public function supprimer(int $id): bool
    {
        $stmt = $this->db->runQuery(
            "UPDATE clients
             SET deleted_at = datetime('now'), modifie_le = datetime('now')
             WHERE id = ? AND deleted_at IS NULL",
            [$id]
        );

        return $stmt->rowCount() > 0;
    }

    public function compterCorbeille(): int
    {
        $count = $this->db->fetchField('SELECT COUNT(*) FROM clients WHERE deleted_at IS NOT NULL');
        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function corbeille(int $limit, int $offset): array
    {
        $rows = $this->db->fetchAll(
            'SELECT c.id, c.prenom, c.nom, c.telephone, c.courriel, c.deleted_at,
                    (SELECT COUNT(*) FROM reservations r WHERE r.client_id = c.id AND r.deleted_at IS NULL) AS reservations_actives
             FROM clients c
             WHERE c.deleted_at IS NOT NULL
             ORDER BY c.deleted_at DESC, c.nom ASC, c.prenom ASC
             LIMIT ? OFFSET ?',
            [$limit, $offset]
        );

        return array_map(fn ($row): array => $this->rowToArray($row), $rows);
    }

    public function restaurer(int $id): bool
    {
        $stmt = $this->db->runQuery(
            "UPDATE clients SET deleted_at = NULL, modifie_le = datetime('now') WHERE id = ? AND deleted_at IS NOT NULL",
            [$id]
        );

        return $stmt->rowCount() > 0;
    }

    /**
     * @return array<string,mixed>|null
     */
    public function trouverParTelephone(string $telephone): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT id FROM clients WHERE telephone = ? AND deleted_at IS NULL',
            [$telephone]
        );

        return $row === null ? null : $this->rowToArray($row);
    }

    public function compterReservationsActives(int $clientId): int
    {
        $count = $this->db->fetchField(
            "SELECT COUNT(*) FROM reservations WHERE client_id = ? AND deleted_at IS NULL AND statut <> 'annulee'",
            [$clientId]
        );

        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * @param array<string,mixed>|object $row
     * @return array<string,mixed>
     */
    private function rowToArray($row): array
    {
        if (is_object($row) && method_exists($row, 'getData')) {
            $data = $row->getData();
            return is_array($data) ? $data : (array) $row;
        }

        return is_array($row) ? $row : (array) $row;
    }
}
