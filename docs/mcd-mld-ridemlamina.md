# MCD / MLD — RideM'lamina

## Perimetre (6 entites)
Entites metier retenues pour le projet : `Utilisateur`, `Categorie`, `Trajet`, `Client` (Customer), `Reservation` (Order), `LigneReservation` (OrderLine).

> Convention retenue : base/tables en francais (`clients`, `reservations`, `lignes_reservation`) pour la coherence metier demandee ; UI en francais ; code PHP selon les conventions du squelette (`App\...`, Twig).

## MCD (textuel)

- **Utilisateur** (id, nom, prenom, courriel, mot_de_passe_hash, role, actif, cree_le)
  - (1,N) cree -> (0,N) **Reservation**
- **Categorie** (id, nom, description)
  - (1,N) classe -> (0,N) **Trajet**
- **Trajet** (id, categorie_id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
  - (1,N) concerne -> (0,N) **LigneReservation**
- **Client** (id, prenom, nom, telephone, courriel, adresse, cree_le, modifie_le)
  - (1,N) passe -> (0,N) **Reservation**
- **Reservation** (id, client_id, utilisateur_id, statut, montant_total_centimes, notes, cree_le, modifie_le)
  - (1,N) contient -> (1,N) **LigneReservation**
- **LigneReservation** (id, reservation_id, trajet_id, quantite, prix_unitaire_centimes, total_ligne_centimes)

Cardinalites principales :
- Un Client passe 0..N Reservations ; une Reservation concerne 1..1 Client.
- Une Reservation contient 1..N LignesReservation ; une LigneReservation appartient a 1..1 Reservation.
- Un Trajet apparait dans 0..N LignesReservation ; une LigneReservation reference 0..1 Trajet (nullable tant que le module trajets n'est pas livre).
- Un Utilisateur cree 0..N Reservations ; une Reservation est creee par 0..1 Utilisateur.

## MLD (SQLite)

### clients
| Colonne | Type | Contraintes |
|---|---|---|
| id | INTEGER | PK AUTOINCREMENT |
| prenom | TEXT | NOT NULL |
| nom | TEXT | NOT NULL |
| telephone | TEXT | NOT NULL, UNIQUE |
| courriel | TEXT | NULL |
| adresse | TEXT | NULL |
| cree_le | TEXT | NOT NULL, DEFAULT datetime('now') |
| modifie_le | TEXT | NOT NULL, DEFAULT datetime('now') |

### reservations
| Colonne | Type | Contraintes |
|---|---|---|
| id | INTEGER | PK AUTOINCREMENT |
| client_id | INTEGER | NOT NULL, FK -> clients(id) ON DELETE RESTRICT |
| utilisateur_id | INTEGER | NULL (FK -> utilisateurs(id) a ajouter quand la table existe) |
| statut | TEXT | NOT NULL, DEFAULT 'en_attente', CHECK IN ('en_attente','confirmee','annulee','payee') |
| montant_total_centimes | INTEGER | NOT NULL, DEFAULT 0, CHECK >= 0 |
| notes | TEXT | NULL |
| cree_le | TEXT | NOT NULL |
| modifie_le | TEXT | NOT NULL |

### lignes_reservation
| Colonne | Type | Contraintes |
|---|---|---|
| id | INTEGER | PK AUTOINCREMENT |
| reservation_id | INTEGER | NOT NULL, FK -> reservations(id) ON DELETE CASCADE |
| trajet_id | INTEGER | NULL (FK -> trajets(id) a ajouter quand la table existe) |
| quantite | INTEGER | NOT NULL, CHECK > 0 |
| prix_unitaire_centimes | INTEGER | NOT NULL, CHECK >= 0 |
| total_ligne_centimes | INTEGER | NOT NULL, CHECK >= 0 |
| cree_le | TEXT | NOT NULL |
| modifie_le | TEXT | NOT NULL |

### Tables prevues (autres membres / niveaux suivants)
- `utilisateurs` (Ismael) : referencee par `reservations.utilisateur_id`.
- `categories` (Ismael) : referencee par `trajets.categorie_id`.
- `trajets` (Ismael) : referencee par `lignes_reservation.trajet_id`.

## Notes de conception
- Montants en centimes (INTEGER) pour eviter les erreurs d'arrondi flottant.
- Suppression client : `ON DELETE RESTRICT` pour preserver l'historique des reservations (comportement a confirmer avec l'equipe).
- Suppression reservation : cascade sur les lignes.
- `PRAGMA foreign_keys = ON` active dans l'initialisation/migration SQLite.
- Source de verite executable : migration `migrations/20261207230000_create_clients_reservations.sql` ; miroir livrable `sql/schema.sql`.
