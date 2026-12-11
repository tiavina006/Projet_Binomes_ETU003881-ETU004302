ALTER TABLE clients ADD COLUMN deleted_at TEXT;

ALTER TABLE reservations ADD COLUMN deleted_at TEXT;

CREATE TABLE IF NOT EXISTS historique_reservations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id INTEGER NOT NULL,
    ancien_statut TEXT,
    nouveau_statut TEXT NOT NULL,
    utilisateur_id INTEGER,
    commentaire TEXT,
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    CONSTRAINT fk_historique_reservation
        FOREIGN KEY (reservation_id) REFERENCES reservations(id)
        ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_clients_deleted_at ON clients(deleted_at);
CREATE INDEX IF NOT EXISTS idx_reservations_deleted_at ON reservations(deleted_at);
CREATE INDEX IF NOT EXISTS idx_historique_reservations_reservation_id ON historique_reservations(reservation_id);
CREATE INDEX IF NOT EXISTS idx_historique_reservations_cree_le ON historique_reservations(cree_le);
