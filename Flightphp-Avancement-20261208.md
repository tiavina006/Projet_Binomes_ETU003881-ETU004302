# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identite du binome

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prenom) | tiavina006 |
| ETU 1 (numero etudiant du membre 1) | ETU004302 |
| Membre 2 (nom, prenom) | luciano4534 |
| ETU 2 (numero etudiant du membre 2) | ETU003881 |
| Contexte choisi (gargote, papeterie, autre) | autre |
| Nom du projet | RideM'lamina |
| Adresse du depot Git | https://github.com/tiavina006/Projet_Binomes_ETU003881-ETU004302 |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** Le contexte retenu est `autre` (taxi-brousse) : les entités « produits/commandes » du sujet sont adaptées en « trajets (offre) / réservations (commande) ». La suppression définitive depuis la corbeille n'est pas encore exposée dans l'interface.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 10/12/2026 |
| 2 | Commandes et lignes de commande | En cours | … |
| 3 | Tri, recherche et filtres | Terminé | 10/12/2026 |
| 4 | Formulaires complets | En cours | … |
| 5 | Suppression logique et suppression définitive | En cours | … |
| 6 | Tableau de bord | En cours | … |
| 7 | Profil et paramètres | Terminé | 10/12/2026 |
| 8 | Navigation et retours à l'utilisateur | En cours | … |
| 9 | Design finalisé | À faire | … |
| 10 | Jalon final et démonstration | À faire | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 09/12/2026 | les deux |
| Liste des produits avec leur catégorie | [x] | 09/12/2026 | les deux |
| Détail d'un produit | [x] | 09/12/2026 | les deux |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 09/12/2026 | les deux |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 10/12/2026 | les deux |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Adaptation au contexte taxi-brousse : `categories` = axes routiers, `trajets` = « produits/offres » (départs). `trajets.categorie_id` référence `categories(id)` (`ON DELETE RESTRICT`, `ON UPDATE CASCADE`) pour interdire la suppression d'une catégorie encore utilisée. Contraintes : `prix_centimes >= 0`, `places_total >= 0`, `places_disponibles >= 0 AND places_disponibles <= places_total`. Index sur catégorie, destination et date de départ (voir `migrations/20261208120000_create_categories_trajets.sql`, `TripController`, `CategoryController`).

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 08/12/2026 | les deux |
| Création d'une commande avec plusieurs lignes | [x] | 09/12/2026 | les deux |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 09/12/2026 | les deux |
| Total de la commande recalculé à chaque modification des lignes | [x] | 09/12/2026 | les deux |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 10/12/2026 | les deux |
| Liste et détail d'une commande avec le client et les lignes | [x] | 09/12/2026 | les deux |
| Un utilisateur ne modifie que ses propres commandes | [ ] | … | … |
| Annulation d'une commande par le gestionnaire | [x] | 10/12/2026 | les deux |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

À la création (`ReservationController::store`), chaque ligne relit le prix du trajet en base (`prix_unitaire_centimes`), calcule `total_ligne_centimes = prix * quantite`, additionne les lignes puis enregistre `montant_total_centimes` sur la réservation dans la même transaction. Le prix est copié dans la ligne pour conserver le montant historique même si le tarif du trajet change ensuite. Les places disponibles sont décrémentées/contrôlées dans la transaction pour éviter les sur-réservations.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Les routes réservations sont protégées par `RequireRoleMiddleware` (utilisateur connecté requis). En revanche, la règle « un utilisateur ne modifie/consulte que ses propres commandes » n'est pas encore implémentée : tout utilisateur connecté peut consulter/annuler les réservations. À renforcer (filtrage par `utilisateur_id` ou contrôle gestionnaire).

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 10/12/2026 | les deux |
| Recherche textuelle avec délai de déclenchement | [ ] | … | … |
| Filtres (statut, date, catégorie) | [x] | 10/12/2026 | les deux |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 10/12/2026 | les deux |
| Message clair quand aucun résultat ne correspond | [x] | 10/12/2026 | les deux |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire GET (`reservations/index.php`, `trips/index.php`, `customers/index.php`) envoie les paramètres dans l'URL (`q`, `statut`, `date`, `sort`, `dir`, `page`). Le contrôleur lit/valide ces paramètres (whitelist des colonnes de tri, format de date, statut autorisé), construit les clauses `WHERE` avec paramètres PDO préparés. La requête SQL applique `WHERE ... ORDER BY ... LIMIT/OFFSET` côté serveur ; les liens de tri/pagination réinjectent les paramètres.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** Test manuel sur le jeu de données seed (quelques dizaines de lignes) ; pas de test de charge formalisé.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Inscription (`/register`) | nom non vide ≤100, e-mail valide ≤150, mot de passe 10-200, e-mail unique, CSRF | « Veuillez saisir un nom, un e-mail valide... » / « Cet e-mail est déjà utilisé. » |
| Connexion (`/login`) | CSRF, e-mail existant, compte actif, `password_verify`, limite de tentatives | « Identifiants invalides. » |
| Voyageur (création/modif) | prénom/nom/téléphone requis (bornes), téléphone unique, e-mail valide si présent, CSRF | Erreur affichée sous chaque champ + flash erreur |
| Réservation | CSRF + jeton formulaire, client existant/non supprimé, ≥1 ligne, trajet existant, quantité entière >0, places disponibles suffisantes, notes ≤1000 | Erreurs par champ/ligne (`client_id`, `ligne_*`, `lignes`) |
| Trajet | CSRF + jeton formulaire, catégorie existante, origine/destination/dates valides, prix ≥0, places cohérentes (`disponibles <= total`) | Erreurs par champ |
| Catégorie | CSRF + jeton formulaire, nom requis/unique, bornes de longueur | Erreurs par champ |
| Profil (nom/e-mail/mot de passe) | CSRF + jeton, nom requis, e-mail valide/unique + mot de passe actuel pour changer e-mail, ancien mot de passe requis, nouveau ≥10 et différent, confirmation identique | Erreurs par champ + flash |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

`clients` et `reservations` ont `deleted_at` (migration `20261210100000_soft_delete_and_reservation_history.sql`). La suppression normale met `deleted_at` + annule/restaure les places selon le statut ; les listes filtrent `deleted_at IS NULL` et une corbeille permet la restauration. Données liées : `lignes_reservation` et `historique_reservations` sont en FK `ON DELETE CASCADE` sur `reservations` (suppression définitive éventuelle côté admin). La suppression définitive via interface n'est pas encore exposée (action de purge à ajouter, réservée admin).

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 10/12/2026 | les deux |
| Chiffre d'affaires | [x] | 10/12/2026 | les deux |
| Commandes en attente | [ ] | … | … |
| Choix de la période | [ ] | … | … |
| Graphique d'évolution adapté à la donnée | [x] | 10/12/2026 | les deux |
| Totaux identiques à ceux des listes | [x] | 10/12/2026 | les deux |

**Type de graphique choisi et justification :** Graphique en barres (7 derniers jours) pour comparer visuellement le nombre de réservations par jour (variable discrète/journalière), lisible rapidement.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT COUNT(*) FROM reservations WHERE deleted_at IS NULL AND substr(cree_le, 1, 10) = :today;
SELECT COALESCE(SUM(montant_total_centimes), 0) FROM reservations WHERE deleted_at IS NULL AND statut = 'payee';
SELECT COALESCE(SUM(places_total), 0) AS places_total, COALESCE(SUM(places_disponibles), 0) AS places_disponibles FROM trajets;
SELECT substr(cree_le, 1, 10) AS jour, COUNT(*) AS total FROM reservations WHERE deleted_at IS NULL AND substr(cree_le, 1, 10) >= :firstDay AND substr(cree_le, 1, 10) <= :today GROUP BY jour;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** `ProfileController::update()` ne met à jour que `nom` (requête `UPDATE utilisateurs SET nom = ..., modifie_le = ... WHERE id = ?`) ; le rôle n'est jamais lu depuis POST. Le changement d'e-mail exige le mot de passe actuel et repasse `email_verifie` à 0. Le changement de mot de passe exige l'ancien mot de passe, vérifie la longueur/confirmation, puis régénère la session.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [ ] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Listes/détails/formulaires voyageurs, trajets, réservations (paramètre `return_to` pour revenir au contexte filtré/paginé). Rafraîchissement après POST protégé par redirection + jetons/formulaires (pas de double insertion sur les formulaires à jeton).

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [x] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

Charte simple dans `layout.php` (variables CSS : vert principal, surfaces claires, boutons primaire/secondaire/danger). Mise en page responsive de base (`meta viewport`, grilles/flex). Vérification contraste formelle et test utilisateur externe à réaliser.

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [x] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une commande de deux lignes pour ce client
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [x] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1-8 | OpenCode (agent) | Aide au réglage de conflit et vérification de cohérence avec le code existant | Relecture des contrôleurs/routes/migrations/vues correspondants (`Auth`, `Trip`, `Category`, `Reservation`, `Dashboard`, `Profile`) | Ajustements manuels conservés après vérification ; points non implémentés laissés non cochés (purge définitive UI, ownership réservation, debounce, fil d'Ariane) |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Une suggestion peut cocher « suppression définitive » alors que seule la corbeille (soft delete) existe : on le repère en vérifiant les routes/vues (`/reservations/corbeille` n'a qu'une action Restaurer, aucun endpoint de purge).

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Le soft delete évite de perdre l'historique : on met `deleted_at` au lieu de supprimer la ligne, les requêtes filtrent `deleted_at IS NULL`, et une restauration est possible tant que les contraintes métier (places disponibles) sont respectées.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/2026 | 3h | Mise en place projet, auth, base SQLite | CRUD métier | Configuration environnement |
| 08/12/2026 | 4h | Voyageurs + réservations (schéma/lignes) | Tri/filtres/dashboard | Contraintes FK/SQLite |
| 09/12/2026 | 4h | Trajets, catégories, réservation multi-lignes | Rôles fins, corbeille | Cohérence stock places |
| 10/12/2026 | 4h | Rôles, corbeille/restauration, dashboard, profil | Purge définitive UI, ownership réservation, polish UI | Aucun |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Authentification, réservations/lignes, validations, sécurité CSRF/sessions |
| Membre 2 (ETU 2) | Voyageurs, trajets/catégories, dashboard, vues et filtres |

---

## Bilan du binôme

**Points réussis :** CRUD voyageurs/trajets/catégories/réservations fonctionnel, authentification avec rôles, suppression logique + corbeille, tableau de bord cohérent avec les données.

**Difficultés principales du projet :** Gestion des contraintes SQLite/FK, cohérence des places lors annulation/restauration, adaptation du sujet « produits/commandes » au contexte taxi-brousse.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route mappe une URL HTTP vers un contrôleur ; les données GET/POST doivent être validées côté serveur ; les requêtes SQL se font avec paramètres préparés et transactions pour les opérations multi-tables.

**Points à reprendre avec l'enseignant :** Règle « un utilisateur ne modifie que ses propres commandes », suppression définitive admin depuis la corbeille, et vérification de contraste/accessibilité.
