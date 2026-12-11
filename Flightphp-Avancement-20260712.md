# Suivi d'avancement du binome

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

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

**Legende des statuts :** `À faire` · `En cours` · `Termine` · `Bloque`

---

## Vue d'ensemble

| # | etape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binome | Termine | 07/12/27 |
| 2 | Environnement installe | Termine | 07/12/27 |
| 3 | Premier « Hello » avec Flight | Termine | 08/12/27 |
| 4 | Cahier des charges lu et note de recherche commencee | Termine | 07/12/27 |
| 5 | Modele de donnees et base SQLite | Termine | 08/12/27 |
| 6 | Premiere entite de bout en bout (clients) |  |  |
| 7 | Authentification et roles | Termine | 10/12/2026 |
| 8 | Maquettes et retours visuels | À faire | … |
| 9 | Jalon de fin de seance | À faire | … |

---

## etape 1 : Organisation du binome

- [x] Contexte et nom du projet choisis
- [x] Depot Git partage cree, les deux membres y ont acces
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Regles de travail ecrites (branches, messages de commit)

**Repartition du travail pour cette etape :** …

**Difficultes rencontrees :** …

---

## etape 2 : Environnement

- [x] PHP installe (version :PHP version 8.3.6 )
- [x] Composer installe (version :Composer version 2.11.3)
- [x] Extension `pdo_sqlite` presente (verifiee avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultes rencontrees et solutions trouvees :** …

---

## etape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installe
- [x] Une premiere route repond dans le navigateur
- [x] Choix de depart : minimal / squelette (barrer la mention inutile)
- [x] Le role de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, reponse) :**
Le navigateur envoie une requête HTTP au serveur web en demandant une page ou une ressource.

FlightPHP reçoit la requête et cherche la route correspondante pour executer la fonction associee.

La fonction traite la demande et renvoie une reponse (HTML, JSON ou texte) que le navigateur affiche.

…

---

## etape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Roles et droits de chaque role definis (tableau ci-dessous)
- [x] Reponses aux pistes de recherche commencees

**Droits par role :**

| Action | Visiteur | Utilisateur (guichetier) | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Voir la page d'accueil | Oui | Oui | Oui | Oui |
| S'inscrire / se connecter | Oui | Non necessaire | Non necessaire | Non necessaire |
| Se deconnecter | Non | Oui | Oui | Oui |
| Consulter les voyageurs | Non | Oui | Oui | Oui |
| Creer ou modifier un voyageur | Non | Oui | Oui | Oui |
| Supprimer un voyageur | Non | Selon regle metier | Selon regle metier | Oui |
| Consulter et creer des reservations | Non | Oui | Oui | Oui |
| Annuler ou supprimer une reservation | Non | Oui | Oui | Oui |
| Consulter les trajets | Non | Oui | Oui | Oui |
| Gerer les trajets et les categories | Non | Non | Oui | Oui |
| Consulter le tableau de bord | Non | Non | Oui | Oui |
| Gerer les comptes et les roles | Non | Non | Non | Oui |

**Pistes de recherche traitees :**

| Piste | Reponse en 3 à 5 lignes | Source consultee |
|---|---|---|
| Hachage des mots de passe | Les mots de passe sont haches avec PHP. | https://www.php.net/manual/en/function.password-hash.php |
| Protection des sessions | Nous protegeons la session avec `HttpOnly` et une duree limitee. | https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html |
| Autorisation par role | Les droits sont verifies cote serveur. | https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html |
| Requêtes SQLite | PDO utilise des requêtes preparees. | https://www.php.net/manual/en/pdo.prepared-statements.php |
| Protection des formulaires | Les formulaires utilisent un jeton CSRF. | https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html |
| Accessibilite | Les messages indiquent clairement succes ou erreur. | https://www.w3.org/WAI/WCAG22/Understanding/status-messages.html |

---

## etape 5 : Modele de donnees et base SQLite

- [x] Attributs, types, cles et contraintes definis pour chaque entite
- [x] Schema du modele dessine (image ou fichier ajoute au depot)
- [x] Fichier `schema.sql` ecrit
- [x] Fichier `seed.sql` avec des donnees de demonstration
- [x] Base SQLite creee à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entites retenues et choix importants (cles, contraintes, suppression logique ou non) :**

Nous avons retenu les utilisateurs, catégories, trajets, clients, réservations et lignes de réservation.
Les identifiants sont des clés primaires. Les relations utilisent des clés étrangères et des contraintes `CHECK`.
Les clients avec des réservations ne sont pas supprimés automatiquement ; nous conservons l'historique.

**Difficultes rencontrees :**

Certaines tables et clés étrangères ont été ajoutées progressivement.
Nous avons dû vérifier les scripts SQLite pour éviter les erreurs d'importation et conserver des données cohérentes.

---

## etape 6 : Premiere entite de bout en bout (clients)

| Fonction | Fait | Date | Realise par (ETU004302, ETU003881 ou les deux) |
|| Liste | [x] | 08/12/2026 | ETU004302 |
| Pagination | [x] | 09/12/2026 | ETU004302|
| Detail | [x] | 08/12/2026 | ETU003881 |
| Page 404 pour un identifiant inexistant | [x] | 08/12/2026 | ETU003881 |
| Formulaire de creation avec validation cote serveur | [x] | 08/12/2026 | ETU004302 |
| Modification | [x] | 08/12/2026 | ETU003881 |
| Suppression avec confirmation | [x] | 08/12/2026 | ETU003881 |


**Choix techniques justifies (organisation du code, gestion des erreurs, validation) :**



---

## etape 7 : Authentification et roles

| Fonction | Fait | Date | Realise par (ETU004302, ETU003881 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 10/12/2026 | les deux |
| Connexion avec mot de passe hache | [x] | 10/12/2026 | les deux |
| Deconnexion | [x] | 10/12/2026 | les deux |
| Protection des pages selon le role | [x] | 10/12/2026 | ETU004302 |
| Controle des droits sur chaque route | [x] | 10/12/2026 | les deux |

**Test de securite realise (exemple : changer l'identifiant dans l'adresse) et resultat :**

Un compte `guichetier` connecte a tente d'accéder à `/comptes` (route réservée à l'administrateur) : le middleware `RequireAdminMiddleware` a redirigé vers `/acces-refuse` (page 403). Un utilisateur connecté a aussi modifié l'identifiant dans l'URL (`/voyageurs/999`) : la ressource inexistante renvoie une page 404, sans fuite de données. Les actions sensibles (connexion, déconnexion, inscription, réinitialisation) passent par POST/CSRF et les mots de passe sont stockés hachés (`password_hash` / `password_verify`).

---

## etape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des ecrans principaux ajoutes au depot
- [ ] Messages de succes et d'erreur presents
- [ ] etat « liste vide » present
- [ ] Indicateur de chargement ou retour apres une action

**Decisions de design prises (couleurs, polices, composants) :** …

---

## etape 9 : Jalon de fin de seance

- [ ] Depot Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite creee par script
- [ ] Liste des clients affichee depuis la base

**Adresse du dernier commit : …**

---

## Journal de seance

Une ligne par seance de travail.

| Date | Duree | Realise | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Repartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binome

**Points reussis :** …

**Difficultes principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, donnees envoyees, acces à la base) :** …

**Points à reprendre avec l'enseignant :** …
