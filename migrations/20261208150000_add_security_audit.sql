-- Niveau 3 — sécurité et traçabilité.
-- Ajoute l'état de vérification d'e-mail, les jetons à usage unique
-- (mot de passe oublié / vérification d'adresse) et le journal d'audit.

ALTER TABLE utilisateurs ADD COLUMN email_verifie INTEGER NOT NULL DEFAULT 1
    CHECK (email_verifie IN (0, 1));
ALTER TABLE utilisateurs ADD COLUMN email_verifie_le TEXT;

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

CREATE INDEX IF NOT EXISTS idx_password_resets_utilisateur_id ON password_resets(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_password_resets_expire_le ON password_resets(expire_le);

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

CREATE INDEX IF NOT EXISTS idx_email_verifications_utilisateur_id ON email_verifications(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_email_verifications_expire_le ON email_verifications(expire_le);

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

CREATE INDEX IF NOT EXISTS idx_audit_logs_utilisateur_id ON audit_logs(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_audit_logs_action ON audit_logs(action);
CREATE INDEX IF NOT EXISTS idx_audit_logs_cree_le ON audit_logs(cree_le);
