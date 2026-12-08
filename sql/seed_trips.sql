-- Categories (axes routiers) et 15 trajets de test (villes malgaches).
-- Les prix sont stockes en centimes d'Ariary (1 Ar = 100 centimes).
-- Rejouable sans doublon via scripts/init_db.php (qui ignore ce seed si des
-- trajets existent deja) ; les categories sont protegees par leur unicite.

INSERT OR IGNORE INTO categories (nom, description) VALUES
('RN1', 'Axe Antananarivo – Tsiroanomandidy'),
('RN2', 'Axe Antananarivo – Toamasina'),
('RN4', 'Axe Antananarivo – Mahajanga'),
('RN6', 'Axe Ambondromamy – Antsiranana'),
('RN7', 'Axe Antananarivo – Toliara');

INSERT INTO trajets (categorie_id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
SELECT id, 'Antananarivo', 'Antsirabe', '2026-12-12 06:30:00', 2000000, 18, 18
FROM categories WHERE nom = 'RN7';

INSERT INTO trajets (categorie_id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
SELECT id, 'Antsirabe', 'Fianarantsoa', '2026-12-13 07:00:00', 3000000, 18, 15
FROM categories WHERE nom = 'RN7';

INSERT INTO trajets (categorie_id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
SELECT id, 'Fianarantsoa', 'Toliara', '2026-12-15 06:00:00', 4500000, 30, 30
FROM categories WHERE nom = 'RN7';

INSERT INTO trajets (categorie_id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
SELECT id, 'Antananarivo', 'Ambositra', '2026-12-14 08:00:00', 2500000, 18, 18
FROM categories WHERE nom = 'RN7';

INSERT INTO trajets (categorie_id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
SELECT id, 'Fianarantsoa', 'Ihosy', '2026-12-16 09:00:00', 2200000, 18, 12
FROM categories WHERE nom = 'RN7';

INSERT INTO trajets (categorie_id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
SELECT id, 'Antananarivo', 'Maevatanana', '2026-12-11 07:30:00', 3000000, 30, 30
FROM categories WHERE nom = 'RN4';

INSERT INTO trajets (categorie_id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
SELECT id, 'Maevatanana', 'Mahajanga', '2026-12-12 06:00:00', 3500000, 30, 25
FROM categories WHERE nom = 'RN4';

INSERT INTO trajets (categorie_id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
SELECT id, 'Antananarivo', 'Mahajanga', '2026-12-18 05:30:00', 6500000, 30, 30
FROM categories WHERE nom = 'RN4';

INSERT INTO trajets (categorie_id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
SELECT id, 'Antananarivo', 'Moramanga', '2026-12-10 07:00:00', 1500000, 18, 18
FROM categories WHERE nom = 'RN2';

INSERT INTO trajets (categorie_id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
SELECT id, 'Moramanga', 'Brickaville', '2026-12-11 08:00:00', 1800000, 18, 16
FROM categories WHERE nom = 'RN2';

INSERT INTO trajets (categorie_id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
SELECT id, 'Antananarivo', 'Toamasina', '2026-12-17 06:30:00', 5000000, 30, 30
FROM categories WHERE nom = 'RN2';

INSERT INTO trajets (categorie_id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
SELECT id, 'Antananarivo', 'Miarinarivo', '2026-12-09 07:00:00', 1200000, 18, 18
FROM categories WHERE nom = 'RN1';

INSERT INTO trajets (categorie_id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
SELECT id, 'Miarinarivo', 'Tsiroanomandidy', '2026-12-10 09:00:00', 1400000, 18, 14
FROM categories WHERE nom = 'RN1';

INSERT INTO trajets (categorie_id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
SELECT id, 'Ambondromamy', 'Antsohihy', '2026-12-19 06:00:00', 4000000, 30, 30
FROM categories WHERE nom = 'RN6';

INSERT INTO trajets (categorie_id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
SELECT id, 'Antsohihy', 'Antsiranana', '2026-12-20 05:30:00', 5500000, 30, 28
FROM categories WHERE nom = 'RN6';
