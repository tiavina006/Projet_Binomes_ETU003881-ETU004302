# TODO — RideM'lamina
**Technologies : Flight PHP + SQLite**

## Organisation de l'équipe

- **Ismael :** Authentification, autorisations, profils, comptes, catégories et trajets.
- **Luciano :** Gestion des voyageurs, réservations et tableau de bord.

Chaque membre travaille sur ses propres fichiers et branches Git afin de limiter les conflits. Les modifications communes sont coordonnées pendant les synchronisations.

---

# Étape 0 : Préparation et conception
 pour les 6 entités.
- [X] Créer `scripts/init_db.php` pour initialiser la base à partir de `schema.sql` et des seeds.
- [X] Créer le layout commun `views/layout
## Ismael — Configuration et conception technique

- [X] Créer le dépôt Git et protéger la branche `main`.
- [X] Définir les conventions : une branche par module, fusion via Pull Request relue par l'autre membre.
- [X] Ajouter `database/*.db` au `.gitignore`.
- [X] Installer Flight PHP avec Composer.
- [X] Vérifier l'extension PHP `pdo_sqlite`.
- [X] Créer la structure des dossiers (`controllers`, `models`, `views`, `middleware`, `public`, `sql`, `database`, `scripts`).
- [X] Rédiger le tableau des droits par rôle (section 3 du cahier des charges).
- [X] Définir la signature de `require_role(...)` et les conventions de nommage des routes.
- [X] Définir les personas et parcours utilisateurs (guichetier, gestionnaire, administrateur).
- [X] Définir l'arborescence du menu selon les rôles.
- [X] Rechercher les pistes fonctionnelles : authentification, autorisation, navigation, profil et paramètres.
- [X] Rechercher les pistes design : comprendre l'utilisateur, structurer l'information, prototyper et tester.

## Luciano — Base de données et conception graphique

- [X] Écrire les tables `Customer`, `Order` et `OrderLine` dans `schema.sql` (clés étrangères et contraintes).
- [X] Réaliser le schéma du modèle de données (MCD/MLD).php` : la base à partir de `schema.sql` et des seeds.
- [X] Créer le layout commun `views/layout.php` : en-tê la base à partir de `schema.sql` et des seeds.
- [X] Créer le layout commun `views/layout.php` : en-tê en-tête, menu, zone de messages et pied de page.
- [X] Définir le format des messages flash (succès et erreur).
- [X] Créer le fichier de notes de recherche (une entrée par piste, 3 à 5 lignes, avec au moins une source fiable).
- [X] Définir la charte graphique : couleurs, typographie, grille et échelle d'espacement.
- [X] Créer un design system minimal : boutons, champs, tableaux et alertes avec leurs différents états.
- [X] Rechercher les pistes fonctionnelles : liste, détail, formulaire, suppression, tableau de bord et retour utilisateur.
- [X] Rechercher les pistes design : identité visuelle, mise en forme, couleur et accessibilité, composants cohérents, retour visuel et états.

---

# Niveau 1 : Socle

**Objectif : inscription, connexion, gestion des rôles et gestion des voyageurs.**

## Ismael — Authentification et gestion des rôles

- [x] Mettre en place la connexion PDO SQLite centralisée avec requêtes préparées.
- [x] Activer `PRAGMA foreign_keys = ON`.
- [x] Développer l'inscription avec `password_hash()`.
- [x] Développer la connexion avec `password_verify()`.
- [x] Développer la déconnexion.
- [x] Afficher un message d'erreur identique pour un e-mail inconnu et un mauvais mot de passe.
- [x] Mettre en place une lime d'erreur identique pour un e-mail inconnu et un mauvais mot e d'erreur identique pour un e-mail inconnu et un mauvais mot e d'erreur identique pour un e-mail inconnu et un mauvais mot ite de tentatives de connexion.
- [x] Sécuriser les sessions : régénération de l'identifiant, cookie `HttpOnly` et durée d'expiration.
- [x] Développer le middleware `require_role()` (vérification côté serveur, rôle jamais envoyé par le client). **À livrer en premier.**
- [x] Créer une page 404 avec `Flight::map('notFound', ...)`.
- [x] Créer une page « Accès refusé ».
- [x] Développer le menu selon le rôle de l'utilisateur.
- [x] Créer les vues d'inscription et de connexion.
- [x] Créer un compte de test par rôle dans `sql/seed_users.sql`.

## Luciano — Gestion des voyageurs

- [X] Développer le CRUD des voyageurs avec requêtes PDO et validation côté serveur.
- [X] Créer la liste des voyageurs avec affichage simple.
- [X] Créer la fiche détaillée d'un voyageur avec ses réservations.
- [X] Gérer le cas d'un identifiant inexistant avec une erreur 404.
- [X] Créer les formulaires de création et de modification.
- [X] Conserver les valeurs saisies après une erreur de validation.
- [X] Afficher des messages d'erreur précis.
- [X] Développer la suppression d'un voyageur avec confirmation.
- [X] Définir le comportement des réservations existantes lors de la suppression d'un voyageur.
- [X] Ajouter les messages de succès et d'erreur sans afficher de détails techniques.
- [X] Gérer l'état « Liste vide ».
- [X] Créer les vues dans `views/customers/`.
- [X] Créer 20 voyageurs de test dans `sql/seed_customers.sql`.
- [X] En attendant la livraison de `require_role()`, utiliser un faux utilisateur codé en dur.

---

# Niveau 2 : Complet

**Objectif : gestion des trajets, réservations, recherche, filtres, profil et tableau de bord.**

## Ismael — Trajets, catégories, profils et comptes

- [x] Développer le CRUD des catégories (axes RN7, RN4, etc.).
- [x] Développer le CRUD des trajets : origine, destination, date/heure, prix et nombre total de places.
- [x] Ajouter une contrainte `CHECK` pour garantir que le nombre de places est supérieur ou égal à 0.
- [x] Développer la liste des trajets avec pagination côté serveur (`LIMIT/OFFSET`).
- [x] Ajouter le tri sur toutes les pages.
- [x] Ajouter la recherche et les filtres par destination et date.
- [x] Créer la fiche détaillée d'un trajet avec ses réservations.
- [x] Utiliser des jointures pour éviter le problème N+1.
- [x] Gérer le cas d'un identifiant de trajet inexistant avec une erreur 404.
- [x] Protéger les formulaires contre le double envoi.
- [x] Développer la modification des informations du profil.
- [x] Empêcher la modification du rôle depuis le profil.
- [x] Développer le changement de mot de passe avec vérification de l'ancien mot de passe.
- [x] Développer le changement d'e-mail avec vérification supplémentaire ou signaler ce point comme ouvert.
- [x] Développer la gestion des comptes par l'administrateur : liste, changement de rôle et désactivation.
- [x] Créer les catégories et 15 trajets de test (villes malgaches) dans `sql/seed_trips.sql`.

## Luciano — Voyageurs avancés, réservations et tableau de bord

### Gestion avancée des voyageurs

- [x] Ajouter la pagination côté serveur à la liste des voyageurs.
- [x] Ajouter le tri et la recherche.
- [x] Ajouter les filtres et conserver les paramètres au retour sur la liste.

### Gestion des réservations

- [x] Développer la création d'une réservation avec plusieurs lignes dans une transaction SQL.
- [x] Contrôler les places disponibles et empêcher le stock de devenir négatif.
- [x] Mettre à jour le nombre de places disponibles après chaque réservation.
- [x] Développer la liste des réservations avec pagination.
- [x] Ajouter le tri, la recherche et les filtres par statut et date.
- [x] Créer la fiche détaillée d'une réservation.
- [x] Gérer le cas d'un identifiant de réservation inexistant avec une erreur 404.
- [x] Développer l'annulation et la suppression avec confirmation.
- [x] Protéger les formulaires contre le double envoi.

### Tableau de bord

- [x] Développer le tableau de bord pour les rôles Gestionnaire et Administrateur.
- [x] Afficher le nombre de réservations du jour.
- [x] Afficher le taux de remplissage.
- [x] Afficher les recettes.
- [x] Ajouter un graphique avec Chart.js.
- [x] Afficher la date de calcul des statistiques.
- [x] Vérifier que les totaux du tableau de bord correspondent à ceux des listes.

### Données de test

- [x] Créer 30 réservations de test dans `sql/seed_orders.sql`.

---

# Niveau 3 : Avancé 

## Ismael — Sécurité et traçabilité

- [x] Développer la fonctionnalité de mot de passe oublié par e-mail.
- [x] Générer un jeton à durée limitée et à usage unique.
- [x] Développer le journal des actions (`AuditLog`).
- [x] Enregistrer les connexions, changements de rôle et suppressions.
- [x] Ajouter la vérification de l'adresse e-mail lors de l'inscription (facultatif).

## Luciano — Gestion avancée des réservations et voyageurs

- [x] Mettre en place la suppression logique (`deleted_at`) des voyageurs et réservations.
- [x] Développer une corbeille permettant de consulter les éléments supprimés.
- [x] Ajouter la restauration des voyageurs et réservations.

- [ ] Développer l'historique des réservations.
- [ ] Enregistrer les changements de statut d'une réservation.

- [x] Développer l'historique des réservations.
- [x] Enregistrer les changements de statut d'une réservation.


---

# Synchronisation de l'équipe

**Durée : 15 minutes par synchronisation.**

## Synchronisation 1 — Authentification

- [ ] Ismael livre le middleware `require_role()` et le système de connexion.
- [ ] Luciano intègre le véritable système d'authentification et retire son faux utilisateur.

## Synchronisation 2 — Modèle Customer

- [ ] Luciano livre le modèle `Customer`.
- [ ] Ismael intègre le modèle `Customer` pour afficher les voyageurs dans la fiche détaillée d'un trajet.

## Synchronisation 3 — Base de données

- [ ] Fusionner les différents fichiers seeds.
- [ ] Vérifier que toutes les tables et données s'importent correctement sur une base vide.
- [ ] Tester les relations et les clés étrangères.

## Synchronisation 4 — Relecture croisée

- [ ] Ismael relit le code de Luciano.
- [ ] Luciano relit le code d'Ismael.
- [ ] Chaque membre doit être capable de présenter l'ensemble de l'application.

---

# Étape finale : Livrables et démonstration

## Ismael — Intégration et documentation technique

- [ ] Fusionner les branches dans `main` et corriger les conflits.
- [ ] Vérifier que `schema.sql` et les seeds s'importent sur une base vide.
- [ ] Rédiger le README : installation, comptes de test et choix techniques.
- [ ] Décider et justifier le choix entre session et jeton.
- [ ] Justifier le choix de SQLite à partir d'une source fiable et présenter ses limites.
- [ ] Compléter ses notes de recherche (3 à 5 lignes par piste, avec au moins une source fiable).
- [ ] Signaler les points non résolus.
- [ ] Vérifier que chaque valeur chiffrée de ses recherches cite une source.

## Luciano — Maquettes et préparation de la démonstration

- [ ] Exporter les maquettes et les ajouter au dépôt Git.
- [ ] Décider si les places sont rendues après l'annulation d'une réservation.
- [ ] Décider si une réservation peut contenir plusieurs trajets (aller-retour).
- [ ] Compléter ses notes de recherche (3 à 5 lignes par piste, avec au moins une source fiable).
- [ ] Signaler les points non résolus.
- [ ] Vérifier que chaque valeur chiffrée de ses recherches cite une source (contraste, taille tactile).
- [ ] Contrôler les retours utilisateur : aucune erreur technique affichée directement et aucun état indiqué uniquement par la couleur.
- [ ] Préparer et répéter la démonstration :
  1. S'inscrire.
  2. Créer un voyageur.
  3. Créer une réservation.
  4. Filtrer une liste.
  5. Tenter une action interdite.
  6. Supprimer un élément avec confirmation.
  7. Consulter le tableau de bord.

---

# Règles de collaboration Git

- [ ] Chaque membre travaille sur ses propres branches.
- [ ] Ismael utilise principalement les branches `feature/auth`, `feature/profil` et `feature/trajets`.
- [ ] Luciano utilise principalement les branches `feature/voyageurs`, `feature/reservations` et `feature/dashboard`.
- [ ] Chaque branche doit correspondre à un module précis.
- [ ] Aucun membre ne pousse directement sur `main`.
- [ ] Chaque Pull Request doit être relue par l'autre membre.
- [ ] Les fichiers communs (`schema.sql`, `views/layout.php`, configuration et routes) doivent être modifiés après concertation.
- [ ] Effectuer régulièrement des synchronisations pour éviter les conflits.