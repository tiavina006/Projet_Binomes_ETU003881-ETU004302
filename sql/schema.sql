-- Schema de base RideM'lamina (SQLite)
-- Tables metier: clients, reservations, lignes_reservation, utilisateurs
-- Remarque: trajet_id/utilisateur_id sont prevus sans FK tant que les tables
-- trajets/utilisateurs ne sont pas livrees (ajouter les FK dans une migration ulterieure).

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS clients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    prenom TEXT NOT NULL,
    nom TEXT NOT NULL,
    telephone TEXT NOT NULL,
    courriel TEXT,
    adresse TEXT,
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    modifie_le TEXT NOT NULL DEFAULT (datetime('now')),
    CONSTRAINT uq_clients_telephone UNIQUE (telephone)
);

CREATE TABLE IF NOT EXISTS reservations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id INTEGER NOT NULL,
    utilisateur_id INTEGER,
    statut TEXT NOT NULL DEFAULT 'en_attente',
    montant_total_centimes INTEGER NOT NULL DEFAULT 0 CHECK (montant_total_centimes >= 0),
    notes TEXT,
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    modifie_le TEXT NOT NULL DEFAULT (datetime('now')),
    CONSTRAINT fk_reservations_client
        FOREIGN KEY (client_id) REFERENCES clients(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT ck_reservations_statut
        CHECK (statut IN ('en_attente', 'confirmee', 'annulee', 'payee'))
);

CREATE TABLE IF NOT EXISTS lignes_reservation (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id INTEGER NOT NULL,
    trajet_id INTEGER,
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire_centimes INTEGER NOT NULL CHECK (prix_unitaire_centimes >= 0),
    total_ligne_centimes INTEGER NOT NULL CHECK (total_ligne_centimes >= 0),
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    modifie_le TEXT NOT NULL DEFAULT (datetime('now')),
    CONSTRAINT fk_lignes_reservation_reservation
        FOREIGN KEY (reservation_id) REFERENCES reservations(id)
        ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS utilisateurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    email TEXT NOT NULL,
    mot_de_passe TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'guichetier'
        CHECK (role IN ('guichetier', 'gestionnaire', 'administrateur')),
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    modifie_le TEXT NOT NULL DEFAULT (datetime('now')),
    CONSTRAINT uq_utilisateurs_email UNIQUE (email)
);

CREATE INDEX IF NOT EXISTS idx_reservations_client_id ON reservations(client_id);
CREATE INDEX IF NOT EXISTS idx_reservations_statut ON reservations(statut);
CREATE INDEX IF NOT EXISTS idx_lignes_reservation_reservation_id ON lignes_reservation(reservation_id);
CREATE INDEX IF NOT EXISTS idx_lignes_reservation_trajet_id ON lignes_reservation(trajet_id);
CREATE INDEX IF NOT EXISTS idx_utilisateurs_role ON utilisateurs(role);
