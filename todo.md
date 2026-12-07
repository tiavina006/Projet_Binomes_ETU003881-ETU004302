# TODO — RideM'lamina (Flight PHP + SQLite)

Chaque niveau est divisé en deux : **Membre 1** et **Membre 2**. Chacun travaille sur ses propres fichiers (modules, branches Git, vues) pour éviter les conflits.

| | **Membre 1** | **Membre 2** |
|---|---|---|
| Modules | Authentification, rôles, profil, comptes, catégories, trajets | Voyageurs, réservations, tableau de bord |
| Branches | `feature/auth`, `feature/profil`, `feature/trajets` | `feature/voyageurs`, `feature/reservations`, `feature/dashboard` |
| Contrôleurs | `AuthController`, `ProfileController`, `AdminController`, `CategoryController`, `TripController` | `CustomerController`, `OrderController`, `DashboardController` |
| Modèles | `User`, `Category`, `Product` (trajet) | `Customer`, `Order`, `OrderLine` |
| Vues | `views/auth/`, `views/profile/`, `views/admin/`, `views/categories/`, `views/trips/` | `views/customers/`, `views/orders/`, `views/dashboard/` |

---

## Étape 0 : Préparation et conception

### Membre 1
- [ ] Créer le dépôt Git, protéger `main`, convenir : une branche par module, merge via pull request relue par l'autre
- [ ] Ajouter `database/*.db` au `.gitignore`
- [ ] Installer Flight (Composer), vérifier l'extension `pdo_sqlite`
- [ ] Créer la structure des dossiers (`controllers`, `models`, `views`, `middleware`, `public`, `sql`, `database`, `scripts`)
- [ ] Rédiger le **tableau des droits par rôle** (section 3 du cahier)
- [ ] Écrire les tables `User`, `Category`, `Product` dans `schema.sql` (syntaxe SQLite : `INTEGER PRIMARY KEY AUTOINCREMENT`, `CHECK`, pas d'`ENUM`)
- [ ] Définir la signature de `require_role(...)` et les conventions de noms de routes
- [ ] Personas et parcours utilisateur (guichetier, gestionnaire, administrateur)
- [ ] Arborescence du menu selon le rôle (tri par cartes)
- [ ] Recherche, pistes fonctionnelles : **Authentification, Autorisation, Navigation, Profil et paramètres**
- [ ] Recherche, pistes design : **Comprendre l'utilisateur, Structurer l'information, Prototyper et tester**

### Membre 2
- [ ] Écrire les tables `Customer`, `Order`, `OrderLine` dans `schema.sql` (clés étrangères, contraintes)
- [ ] Schéma du modèle de données (MCD/MLD) pour les 6 entités
- [ ] Écrire `scripts/init_db.php` (création de la base à partir de `schema.sql` et des seeds)
- [ ] Créer le layout commun (`views/layout.php`) : en-tête, menu, zone de messages, pied de page
- [ ] Définir le format des messages flash (succès, erreur)
- [ ] Créer le fichier de la note de recherche (une entrée par piste, 3 à 5 lignes, au moins une source fiable)
- [ ] Charte graphique : couleurs, typographie, grille, échelle d'espacement
- [ ] Composants cohérents (design system minimal) : boutons, champs, tableaux, alertes, avec leurs états
- [ ] Recherche, pistes fonctionnelles : **Liste, Détail, Formulaire, Suppression, Tableau de bord, Retour utilisateur**
- [ ] Recherche, pistes design : **Identité visuelle, Mise en forme, Couleur et accessibilité, Composants cohérents, Retour visuel et états**

---

## Niveau 1 : socle
*Inscription, connexion, rôles, gestion des clients (voyageurs)*

### Membre 1 : authentification et rôles
- [ ] Connexion PDO SQLite centralisée (requêtes préparées) avec `PRAGMA foreign_keys = ON`
- [ ] Inscription avec `password_hash`, connexion avec `password_verify`, déconnexion
- [ ] Message d'erreur de connexion identique pour « e-mail inconnu » et « mauvais mot de passe »
- [ ] Limite de tentatives de connexion
- [ ] Session sécurisée (régénération de l'identifiant, cookie `HttpOnly`, durée d'expiration)
- [ ] **Middleware `require_role()`** (vérification côté serveur, rôle jamais envoyé par le client) → à livrer en premier
- [ ] Page 404 via `Flight::map('notFound', ...)` et page « accès refusé »
- [ ] Menu selon le rôle

- [ ] Vues : inscription, connexion
- [ ] Seed : un compte de test par rôle → `sql/seed_users.sql`

### Membre 2 : gestion des voyageurs
- [ ] CRUD voyageurs : requêtes PDO, validation côté serveur
- [ ] Liste des voyageurs (affichage simple)
- [ ] Fiche détail avec ses réservations ; identifiant inexistant → 404
- [ ] Formulaire création/modification : valeurs conservées après une erreur, messages d'erreur précis
- [ ] Suppression avec confirmation (et décision sur les réservations existantes du voyageur)
- [ ] Messages de succès/erreur sans détail technique, état « liste vide »

- [ ] Vues : `views/customers/`
- [ ] Seed : 20 voyageurs → `sql/seed_customers.sql`
- [ ] En attendant `require_role()` : utiliser un faux utilisateur codé en dur

---

## Niveau 2 : complet
*Trajets et réservations, tri, recherche, filtres, tableau de bord, profil*

### Membre 1 : trajets, profil, comptes
- [ ] CRUD catégories (axes RN7, RN4, etc.)
- [ ] CRUD trajets : origine, destination, date/heure, prix, places totales (`CHECK` places ≥ 0)
- [ ] Liste des trajets : pagination côté serveur (`LIMIT/OFFSET`), tri sur toutes les pages, recherche, filtres (destination, date)
- [ ] Fiche trajet avec ses réservations (jointures, pas de N+1) ; identifiant inexistant → 404
- [ ] Protection contre le double envoi de ses formulaires
- [ ] Profil : modification des informations ; le rôle n'est **pas** modifiable depuis le profil
- [ ] Changement de mot de passe avec demande de l'ancien
- [ ] Changement d'e-mail avec vérification supplémentaire (ou point ouvert signalé)
- [ ] Gestion des comptes (Administrateur) : liste, changement de rôle, désactivation

- [ ] Seed : catégories et 15 trajets (villes malgaches) → `sql/seed_trips.sql`

### Membre 2 : voyageurs avancés, réservations, tableau de bord
- [ ] Liste des voyageurs : pagination côté serveur, tri, recherche, filtres conservés au retour
- [ ] Création de réservation avec plusieurs lignes, dans une **transaction SQL**
- [ ] Contrôle des places disponibles (jamais sous 0) et mise à jour du stock de places
- [ ] Liste des réservations : pagination, tri, recherche, filtres (statut, date)
- [ ] Fiche réservation ; identifiant inexistant → 404
- [ ] Annulation/suppression avec confirmation
- [ ] Protection contre le double envoi de ses formulaires
- [ ] Tableau de bord (Gestionnaire/Admin) : réservations du jour, taux de remplissage, recettes + un graphique (Chart.js), avec date de calcul
- [ ] Totaux du tableau de bord identiques à ceux des listes

- [ ] Seed : 30 réservations → `sql/seed_orders.sql`

---

## Niveau 3 : avancé (si le temps le permet)

### Membre 1
- [ ] Mot de passe oublié par e-mail (jeton à durée limitée, usage unique)
- [ ] Journal des actions (`AuditLog`) : connexions, changements de rôle, suppressions
- [ ] Vérification de l'adresse e-mail à l'inscription (facultatif)

### Membre 2
- [ ] Suppression logique (`deleted_at`) des voyageurs et réservations
- [ ] Corbeille avec restauration
- [ ] Historique d'une réservation (changements de statut)

---

## Synchronisation (15 min chacune)
- [ ] **Sync 1** : Membre 1 livre `require_role()` et la connexion → Membre 2 retire son faux utilisateur
- [ ] **Sync 2** : Membre 2 livre le modèle `Customer` → Membre 1 l'utilise pour la fiche trajet
- [ ] **Sync 3** : fusion des seeds sur une base vide, vérification que tout s'importe
- [ ] **Sync 4** : chacun relit le code de l'autre (chacun doit savoir présenter l'ensemble)

---

## Étape finale : livrables et démonstration

### Membre 1
- [ ] Fusionner les branches dans `main`, corriger les conflits
- [ ] Vérifier que `schema.sql` + seeds s'importent sur une base vide
- [ ] README : installation, comptes de test, choix techniques
- [ ] Décider et justifier : session ou jeton
- [ ] Justifier le choix de SQLite (source) et noter ses limites
- [ ] Note de recherche : compléter ses pistes (3 à 5 lignes, au moins une source fiable, points non résolus signalés)
- [ ] Vérifier que chaque valeur chiffrée de ses pistes cite une source

### Membre 2
- [ ] Exporter les maquettes et les ajouter au dépôt
- [ ] Décider : annulation d'une réservation, les places sont-elles rendues ?
- [ ] Décider : une réservation peut-elle contenir plusieurs trajets (aller-retour) ?
- [ ] Note de recherche : compléter ses pistes (3 à 5 lignes, au moins une source fiable, points non résolus signalés)
- [ ] Vérifier que chaque valeur chiffrée de ses pistes cite une source (contraste, taille tactile)
- [ ] Contrôler le retour utilisateur : aucune erreur technique affichée telle quelle, aucun état signalé par la couleur seule
- [ ] Préparer et répéter la démo : s'inscrire → créer un voyageur et une réservation → filtrer une liste → tenter une action interdite → supprimer avec confirmation → consulter le tableau de bord