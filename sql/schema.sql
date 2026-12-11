-- Schema de base RideM'lamina (SQLite)
-- Tables metier: utilisateurs, categories, trajets, clients, reservations,
-- lignes_reservation.
-- Remarque: lignes_reservation.trajet_id reste sans FK pour ne pas reconstruire
-- la table sur les bases existantes ; la suppression d'un trajet reserve est
-- bloquee par l'application.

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
    deleted_at TEXT,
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
    deleted_at TEXT,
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
    email_verifie INTEGER NOT NULL DEFAULT 1 CHECK (email_verifie IN (0, 1)),
    email_verifie_le TEXT,
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    modifie_le TEXT NOT NULL DEFAULT (datetime('now')),
    CONSTRAINT uq_utilisateurs_email UNIQUE (email)
);

CREATE TABLE IF NOT EXISTS password_resets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL,
    expire_le TEXT NOT NULL,
    utilise_le TEXT,
    demande_ip TEXT,
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    CONSTRAINT uq_password_resets_token_hash UNIQUE (token_hash),
    CONSTRAINT fk_password_resets_utilisateur
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
        ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS email_verifications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL,
    expire_le TEXT NOT NULL,
    utilise_le TEXT,
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    CONSTRAINT uq_email_verifications_token_hash UNIQUE (token_hash),
    CONSTRAINT fk_email_verifications_utilisateur
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
        ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER,
    utilisateur_nom TEXT,
    utilisateur_role TEXT,
    action TEXT NOT NULL,
    entite TEXT,
    entite_id INTEGER,
    details TEXT,
    ip TEXT,
    user_agent TEXT,
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    CONSTRAINT fk_audit_logs_utilisateur
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
        ON DELETE SET NULL ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    description TEXT,
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    modifie_le TEXT NOT NULL DEFAULT (datetime('now')),
    CONSTRAINT uq_categories_nom UNIQUE (nom)
);

CREATE TABLE IF NOT EXISTS trajets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    categorie_id INTEGER NOT NULL,
    origine TEXT NOT NULL,
    destination TEXT NOT NULL,
    date_depart TEXT NOT NULL,
    prix_centimes INTEGER NOT NULL DEFAULT 0 CHECK (prix_centimes >= 0),
    places_total INTEGER NOT NULL DEFAULT 0 CHECK (places_total >= 0),
    places_disponibles INTEGER NOT NULL DEFAULT 0
        CHECK (places_disponibles >= 0 AND places_disponibles <= places_total),
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    modifie_le TEXT NOT NULL DEFAULT (datetime('now')),
    CONSTRAINT fk_trajets_categorie
        FOREIGN KEY (categorie_id) REFERENCES categories(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
);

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

CREATE INDEX IF NOT EXISTS idx_reservations_client_id ON reservations(client_id);
CREATE INDEX IF NOT EXISTS idx_reservations_statut ON reservations(statut);
CREATE INDEX IF NOT EXISTS idx_clients_deleted_at ON clients(deleted_at);
CREATE INDEX IF NOT EXISTS idx_reservations_deleted_at ON reservations(deleted_at);
CREATE INDEX IF NOT EXISTS idx_historique_reservations_reservation_id ON historique_reservations(reservation_id);
CREATE INDEX IF NOT EXISTS idx_historique_reservations_cree_le ON historique_reservations(cree_le);
CREATE INDEX IF NOT EXISTS idx_lignes_reservation_reservation_id ON lignes_reservation(reservation_id);
CREATE INDEX IF NOT EXISTS idx_lignes_reservation_trajet_id ON lignes_reservation(trajet_id);
CREATE INDEX IF NOT EXISTS idx_utilisateurs_role ON utilisateurs(role);
CREATE INDEX IF NOT EXISTS idx_password_resets_utilisateur_id ON password_resets(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_password_resets_expire_le ON password_resets(expire_le);
CREATE INDEX IF NOT EXISTS idx_email_verifications_utilisateur_id ON email_verifications(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_email_verifications_expire_le ON email_verifications(expire_le);
CREATE INDEX IF NOT EXISTS idx_audit_logs_utilisateur_id ON audit_logs(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_audit_logs_action ON audit_logs(action);
CREATE INDEX IF NOT EXISTS idx_audit_logs_cree_le ON audit_logs(cree_le);
CREATE INDEX IF NOT EXISTS idx_trajets_categorie_id ON trajets(categorie_id);
CREATE INDEX IF NOT EXISTS idx_trajets_destination ON trajets(destination);
CREATE INDEX IF NOT EXISTS idx_trajets_date_depart ON trajets(date_depart);
