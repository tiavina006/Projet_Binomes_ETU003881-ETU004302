-- RideM'lamina : categories (axes) et trajets.
-- SQLite uniquement (le projet n'a pas encore de variante MySQL pour les tables metier).

PRAGMA foreign_keys = ON;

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

CREATE INDEX IF NOT EXISTS idx_trajets_categorie_id ON trajets(categorie_id);
CREATE INDEX IF NOT EXISTS idx_trajets_destination ON trajets(destination);
CREATE INDEX IF NOT EXISTS idx_trajets_date_depart ON trajets(date_depart);
