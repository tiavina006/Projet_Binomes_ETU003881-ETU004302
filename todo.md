# TODO — Projet Taxi-brousse (Flight PHP + MySQL)

Principe : après une courte **étape commune**, chacun travaille sur **ses propres modules, de bout en bout** (base de données, PHP, vues, maquettes, recherche). Les fichiers sont séparés pour éviter les conflits Git.

| | **Personne A** | **Personne B** |
|---|---|---|
| Modules | Authentification, rôles, voyageurs, profil, gestion des comptes | Catégories, trajets, réservations, tableau de bord |
| Branches | `feature/auth`, `feature/voyageurs`, `feature/profil` | `feature/trajets`, `feature/reservations`, `feature/dashboard` |
| Contrôleurs | `AuthController`, `CustomerController`, `ProfileController`, `AdminController` | `CategoryController`, `TripController`, `OrderController`, `DashboardController` |
| Modèles | `User`, `Customer` | `Category`, `Product` (trajet), `Order`, `OrderLine` |
| Vues | `views/auth/`, `views/customers/`, `views/profile/`, `views/admin/` | `views/categories/`, `views/trips/`, `views/orders/`, `views/dashboard/` |

---

## Étape 0 : à faire ENSEMBLE (1 séance, avant de se séparer)
- [ ] Créer le dépôt Git, protéger `main`, convenir : une branche par module, merge via pull request relue par l'autre
- [ ] Installer Flight (Composer) et MySQL, créer la structure des dossiers (`controllers`, `models`, `views`, `middleware`, `public`, `sql`)
- [ ] Choisir le nom de l'application et les libellés
- [ ] Rédiger le **tableau des droits par rôle** (section 3 du cahier)
- [ ] Écrire `schema.sql` complet (6 tables + contraintes) et le schéma du modèle de données
- [ ] Créer le layout commun (`views/layout.php`) : en-tête, menu, zone de messages, pied de page
- [ ] Fixer les conventions : noms de routes, noms de colonnes, format des messages flash, fonction `require_role(...)`
- [ ] Créer le fichier de la note de recherche avec les pistes ci-dessous déjà réparties

> Après cette étape, A et B ne dépendent plus l'un de l'autre pour avancer.

---

# PERSONNE A — Authentification, rôles, voyageurs, profil, comptes

## A1. Conception et recherche
- [ ] Personas et parcours utilisateur (guichetier, gestionnaire, administrateur)
- [ ] Arborescence du menu selon le rôle (tri par cartes)
- [ ] Maquettes : inscription, connexion, liste/fiche/formulaire voyageur, profil, gestion des comptes (avec états vide, chargement, erreur)
- [ ] Recherche, pistes **fonctionnelles** : Authentification, Autorisation, Navigation, Formulaire, Suppression, Profil et paramètres
- [ ] Recherche, pistes **design** : Comprendre l'utilisateur, Structurer l'information, Prototyper et tester

## A2. Niveau 1 : socle
- [ ] Connexion PDO centralisée (requêtes préparées)
- [ ] Inscription avec `password_hash`, connexion avec `password_verify`, déconnexion
- [ ] Session sécurisée (régénération de l'identifiant, cookie `HttpOnly`)
- [ ] **Middleware de rôle `require_role()`** (vérification côté serveur) → à livrer en premier, B en a besoin
- [ ] Page 404 via `Flight::map('notFound', ...)` et page « accès refusé »
- [ ] CRUD voyageurs : liste, fiche détail, formulaire création/modification avec validation serveur
- [ ] Suppression d'un voyageur avec confirmation (et règle pour ses réservations existantes)
- [ ] Vues : inscription, connexion, voyageurs, messages de succès/erreur, état vide

## A3. Niveau 2
- [ ] Liste des voyageurs : pagination côté serveur, tri, recherche, filtres
- [ ] Protection contre le double envoi des formulaires de son périmètre
- [ ] Profil : modification des informations et du mot de passe (ancien mot de passe demandé)
- [ ] Gestion des comptes (Administrateur) : liste, changement de rôle, désactivation
- [ ] Seed : comptes de test (un par rôle) et 20 voyageurs → `sql/seed_users_customers.sql`

## A4. Niveau 3 : si le temps le permet
- [ ] Mot de passe oublié par e-mail (jeton à durée limitée)
- [ ] Suppression logique des voyageurs (`deleted_at`) et corbeille
- [ ] Journal des actions (`AuditLog`) : connexions, changements de rôle

---

# PERSONNE B — Trajets, réservations, tableau de bord

## B1. Conception et recherche
- [ ] Charte graphique : couleurs, typographie, grille, échelle d'espacement
- [ ] Composants cohérents (design system minimal) : boutons, champs, tableaux, alertes, avec leurs états
- [ ] Maquettes : catégories, liste/fiche/formulaire trajet, liste/fiche/formulaire réservation, tableau de bord
- [ ] Recherche, pistes **fonctionnelles** : Liste, Détail, Tableau de bord, Retour utilisateur
- [ ] Recherche, pistes **design** : Identité visuelle, Mise en forme, Couleur et accessibilité, Composants cohérents, Retour visuel et états

## B2. Niveau 2 : complet
- [ ] CRUD catégories (axes RN7, RN4, etc.)
- [ ] CRUD trajets : origine, destination, date/heure, prix, places totales
- [ ] Liste des trajets : pagination côté serveur, tri, recherche, filtres (destination, date)
- [ ] Fiche trajet avec ses réservations (éviter le problème N+1 : jointures)
- [ ] Réservation avec lignes, dans une **transaction SQL**
- [ ] Contrôle des places disponibles (jamais sous 0) et mise à jour du stock
- [ ] Liste des réservations : pagination, tri, recherche, filtres (statut, date)
- [ ] Fiche réservation, comportement pour un identifiant inexistant (404)
- [ ] Protection contre le double envoi des formulaires de son périmètre
- [ ] Suppression/annulation avec confirmation (et décision : les places sont-elles rendues ?)
- [ ] Tableau de bord (Gestionnaire/Admin) : réservations du jour, taux de remplissage, recettes + un graphique (Chart.js)
- [ ] Seed : catégories, 15 trajets (villes malgaches), 30 réservations → `sql/seed_trips_orders.sql`

## B3. Niveau 3 : si le temps le permet
- [ ] Suppression logique des trajets et réservations (`deleted_at`), corbeille avec restauration
- [ ] Historique d'une réservation (changements de statut)

---

## Points de synchronisation (courts, 15 min)
- [ ] **Sync 1** : A livre `require_role()` et la connexion → B peut protéger ses routes. En attendant, B utilise un faux utilisateur codé en dur
- [ ] **Sync 2** : A livre le modèle `Customer` → B branche le choix du voyageur dans le formulaire de réservation. En attendant, B utilise les voyageurs du seed
- [ ] **Sync 3** : fusion des deux seeds sur une base vide, vérification que tout s'importe
- [ ] **Sync 4** : chacun relit le code de l'autre (chacun doit savoir présenter l'ensemble)

---

## Étape finale : à faire ENSEMBLE
- [ ] Fusionner les branches dans `main`, corriger les conflits
- [ ] Vérifier que `schema.sql` + seeds s'importent sur une base vide
- [ ] README : installation, comptes de test, choix techniques justifiés
- [ ] Note de recherche : 3 à 5 lignes par piste, au moins une source fiable, points non résolus signalés
- [ ] Vérifier que chaque valeur chiffrée (contraste, taille tactile, durée de session) cite une source
- [ ] Maquettes exportées et ajoutées au dépôt
- [ ] Répéter la démo : s'inscrire → créer un voyageur et une réservation → filtrer une liste → tenter une action interdite → supprimer avec confirmation → consulter le tableau de bord
- [ ] Décider : session ou jeton (justifier le choix)
