# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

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

## Prérequis : niveau 2 validé

- [X] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [X] Tri, recherche et filtres fonctionnent côté serveur
- [X] La suppression logique (`deleted_at`) fonctionne
- [X] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [X] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 2026-12-09 |
| 2 | Vérification de l'adresse e-mail | En cours | … |
| 3 | Journal des actions sensibles | À faire | … |
| 4 | Historique des changements de statut des commandes | À faire | … |
| 5 | Tests de sécurité de la partie 1 | À faire | … |
| 6 | Jalon de la partie 1 | À faire | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 2026-12-09 | Ismael (git) — attribution ETU 1/ETU 2 à confirmer |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 2026-12-09 | Ismael (git) — attribution ETU 1/ETU 2 à confirmer |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 2026-12-09 | Ismael (git) — attribution ETU 1/ETU 2 à confirmer |
| Page de saisie du nouveau mot de passe | [x] | 2026-12-09 | Ismael (git) — attribution ETU 1/ETU 2 à confirmer |
| Jeton à usage unique, invalidé après emploi | [x] | 2026-12-09 | Ismael (git) — attribution ETU 1/ETU 2 à confirmer |
| Message identique que le compte existe ou non | [x] | 2026-12-09 | Ismael (git) — attribution ETU 1/ETU 2 à confirmer |
| Limite du nombre de demandes par adresse ou par période | [x] | 2026-12-09 | Ismael (git) — attribution ETU 1/ETU 2 à confirmer |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 60 minutes par défaut (`security.password_reset_ttl` dans `config.php` / `.env`, borné entre 5 et 1440 min dans `AuthController`). Délai assez court pour limiter la fenêtre d'abus si le mail est compromis, mais suffisant pour laisser l'utilisateur consulter sa boîte mail.
- Jeton stocké en clair ou haché, avec la raison : jeton aléatoire de 32 octets (`random_bytes(32)`, 64 caractères hex) envoyé dans le lien ; seule son empreinte `SHA-256` (`hash('sha256', $token)`) est stockée en base (`password_resets.token_hash`). Une fuite de la base ne permet donc pas de réutiliser un lien valide.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : simulé par défaut (`mail.transport=log`) via `App\Utils\Mailer`, qui écrit le message dans `app/log/mail.log` (lien visible pour les tests locaux). Passage possible en envoi réel avec `mail.transport=mail` (PHP `mail()` / MTA configuré).

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**
Le jeton de réinitialisation donne un accès direct au changement de mot de passe, c'est donc un secret temporaire sensible. L'expiration limite la fenêtre d'attaque si le lien est intercepté, transféré ou oublié dans une boîte mail. L'usage unique (consommation atomique en base, invalidation des autres jetons du compte) empêche sa réutilisation après un reset réussi ou lors d'une double soumission.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 2026-12-09 | Ismael (git) — attribution ETU 1/ETU 2 à confirmer |
| Lien de vérification envoyé à l'inscription | [x] | 2026-12-09 | Ismael (git) — attribution ETU 1/ETU 2 à confirmer |
| Renvoi possible du lien | [ ] | … | … |
| Accès limité tant que l'adresse n'est pas vérifiée | [ ] | … | … |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [ ] | … | … |
| Ancienne adresse conservée jusqu'à la confirmation | [ ] | … | … |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Règle retenue : l'utilisateur peut se connecter et utiliser l'application même si son adresse e-mail n'est pas encore vérifiée.  
Justification : cela évite de bloquer les tests et la démonstration. L'application prévient seulement l'utilisateur (message à la connexion + badge « Non vérifiée » sur le profil). Plus tard, on pourrait bloquer les actions sensibles tant que l'e-mail n'est pas vérifié.

**Écarts constatés (à traiter pour clôturer l'étape) :**

- Il n'y a pas de bouton pour renvoyer le lien de vérification.
- Quand l'utilisateur change son e-mail, la nouvelle adresse remplace tout de suite l'ancienne et devient « non vérifiée », mais aucun nouveau lien de vérification n'est envoyé.
- L'ancienne adresse n'est pas conservée en attendant la confirmation : il faudrait garder l'ancienne adresse active jusqu'à ce que la nouvelle soit confirmée.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [ ] | … | … |
| Connexions échouées enregistrées | [ ] | … | … |
| Suppressions (logiques et définitives) enregistrées | [ ] | … | … |
| Changements de rôle enregistrés | [ ] | … | … |
| Écran `/admin/journal` réservé à l'administrateur | [ ] | … | … |
| Liste paginée avec filtre par action, utilisateur et date | [ ] | … | … |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [ ] | … | … |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| … | … |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [ ] | … | … |
| Enregistrement automatique à chaque changement de statut | [ ] | … | … |
| Affichage chronologique dans le détail d'une commande | [ ] | … | … |
| Transitions de statut autorisées définies et contrôlées côté serveur | [ ] | … | … |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| … | … | … |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | … |
| Jeton de réinitialisation déjà utilisé | Refusé | … |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | … |
| Plusieurs demandes rapprochées | Limite appliquée | … |
| Accès au journal avec un compte non administrateur | Refus (403) | … |
| Changement de statut non autorisé par un utilisateur | Refus | … |

**Autres tests réalisés :** …

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan de la partie 1

**Points réussis :** …

**Difficultés principales :** …

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** …

**Points à reprendre avec l'enseignant :** …
