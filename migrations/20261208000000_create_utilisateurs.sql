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

CREATE INDEX IF NOT EXISTS idx_utilisateurs_role ON utilisateurs(role);
 