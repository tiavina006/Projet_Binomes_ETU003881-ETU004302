# Notes de recherche — Luciano (RideM'lamina)

Format : 1 entrée par piste, 3-5 lignes, au moins 1 source fiable.
Convention flash (projet) : session `flash = {type: "success"|"error", message: "..."}` ; affichage Twig `_flash.twig` avec préfixe texte « Succès : » / « Erreur : » (jamais la couleur seule).

## Pistes fonctionnelles

### 1. Liste
- Afficher les données essentielles en tableau (colonnes triables, actions par ligne) avec pagination côté serveur (`LIMIT/OFFSET`) pour garder des temps de réponse stables.
- Prévoir un état « liste vide » explicite (message + action proposée) plutôt qu'un tableau vide.
- Conserver les paramètres de recherche/filtre/tri dans l'URL pour permettre le retour à la liste sans perdre le contexte.
Source : GOV.UK Design System — “Table” / patterns de liste. https://design-system.service.gov.uk/components/table/

### 2. Détail
- Regrouper les informations par blocs lisibles (identité, réservations liées, actions) avec un titre clair et un fil d'Ariane/retour liste.
- Gérer l'identifiant inexistant par une vraie réponse 404 (page dédiée) et non un écran vide ou une erreur technique.
- Charger les relations nécessaires par jointures pour éviter le problème N+1 sur la fiche.
Source : Nielsen Norman Group — “Visibility of System Status” / principes de clarté des pages. https://www.nngroup.com/articles/ten-usability-heuristics/

### 3. Formulaire
- Valider côté serveur (source de vérité) et côté client (confort) ; réafficher les valeurs saisies et les erreurs près des champs concernés.
- Libellés explicites, indication des champs obligatoires, messages d'erreur concrets (quoi corriger) ; éviter les placeholders comme seul libellé.
- Protéger contre le double envoi (désactivation bouton après soumission + jeton/contrôle serveur).
Source : W3C WAI — “Forms Tutorial”. https://www.w3.org/WAI/tutorials/forms/

### 4. Suppression
- Exiger une confirmation explicite (nom de l'élément + action irréversible) avant suppression ; proposer annulation.
- Définir la règle métier : suppression refusée/restrictive si des réservations existent, ou suppression logique (`deleted_at`) avec corbeille.
- Après action, afficher un message flash de succès/erreur et rediriger vers la liste (pattern PRG : Post/Redirect/Get).
Source : OWASP — confirmation d'actions sensibles / protection CSRF (à appliquer aux formulaires POST). https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html

### 5. Tableau de bord
- Afficher peu d'indicateurs clés (KPI) avec libellé, valeur, période/date de calcul et comparaison utile (ex. réservations du jour, taux de remplissage, recettes).
- Les totaux doivent correspondre aux listes sources (même définition métier) ; toute valeur chiffrée affichée doit être traçable.
- Graphiques simples (barres/lignes) avec légende texte ; ne pas transmettre l'information uniquement par la couleur.
Source : Stephen Few (dashboard design principles, résumé) / Chart.js documentation. https://www.chartjs.org/docs/latest/

### 6. Retour utilisateur
- Messages flash succès/erreur visibles en haut de page, texte explicite, rôle ARIA (`status`/`alert`) ; disparaissent du flux après lecture (consommés).
- Couvrir les états : chargement, vide, erreur de validation, erreur serveur, succès ; jamais d'erreur technique brute affichée.
- Conserver la cohérence de position/couleur/icône des retours sur tous les écrans.
Source : W3C WAI — “Feedback & Messages”. https://www.w3.org/WAI/WCAG2Understanding/status-messages.html

## Pistes design

### 7. Identité visuelle
- Identité sobre “transport/local” : vert profond (confiance), surfaces claires, accents limités ; logo/nom « RideM'lamina » visible sur chaque page.
- Ton visuel cohérent (coins arrondis modérés, ombres légères) pour un outil de guichet lisible.
- Décliner la même identité sur accueil, listes, formulaires et tableaux de bord.
Source : Material Design — identité/brand consistency (référence). https://m3.material.io/foundations/content-design/overview

### 8. Mise en forme
- Grille simple : largeur max ~1100px, colonnes fluides, espacement régulier (échelle 4/8/16/24/32 px).
- Hiérarchie typographique claire (H1/H2/corps/labels), interlignage confortable, longueur de ligne maîtrisée.
- Espaces blancs pour séparer les blocs (formulaire, tableau, carte) et réduire la charge cognitive.
Source : web.dev — “Responsive layout grid” / mise en forme. https://web.dev/articles/responsive-web-design-basics

### 9. Couleur et accessibilité
- Contraste texte/fond conforme WCAG AA (minimum 4.5:1 pour texte normal ; 3:1 pour grands textes/composants UI).
- Ne jamais utiliser la couleur seule pour porter l'état (ajouter texte/icône : “Succès/Erreur”, libellés).
- Focus clavier visible, zones tactiles suffisantes (>= 44x44 px recommandation WCAG 2.2 cible).
Source : W3C WCAG 2.2 — contrastes et focus. https://www.w3.org/TR/WCAG22/

### 10. Composants cohérents
- Un seul style par composant : boutons (primaire/secondaire/danger), champs, tableaux, alertes, avec états (normal, hover, focus, disabled, erreur).
- Réutiliser les mêmes classes/composants Twig pour éviter les variantes divergentes.
- Documenter les composants dans un design system minimal (ce dépôt : styles dans `app/views/layout.twig`).
Source : GOV.UK Design System — composants et états. https://design-system.service.gov.uk/components/

### 11. Retour visuel et états
- États explicites pour chaque action : chargement (désactivation + indicateur), succès (flash), erreur (message), vide (empty state).
- Champs invalides marqués visuellement + message textuel ; bouton désactivé pendant soumission pour éviter le double clic.
- Préserver la visibilité du focus clavier (`:focus-visible`) sur tous les contrôles interactifs.
Source : W3C WCAG 2.2 — “Focus Appearance” / “Status Messages”. https://www.w3.org/WAI/WCAG22/Understanding/focus-appearance.html

## Charte graphique (résumé)

- **Couleurs :** fond `#F5F7FB`, surface `#FFFFFF`, texte `#18212B`, primaire `#1F6F5C` (hover `#165243`), danger `#B23A48`, succès `#1F7A4D`, bordure `#D7E1EA`, focus `#0F5BD8`.
- **Typographie :** `Segoe UI / Noto Sans / Arial / sans-serif` ; H1 1.8rem, H2 1.3rem, corps 1rem, interlignage 1.5.
- **Grille :** conteneur max 1100px, marges latérales fluides, cartes empilées.
- **Espacement :** échelle 4 / 8 / 16 / 24 / 32 px (`--space-1` à `--space-5`).
- **Composants (mini design system) :** `.btn` (primary/secondary/danger/disabled), `.field` (label/hint/error/has-error), `table` + `.empty-state`, `.flash` (success/error). Implémentés dans `app/views/layout.twig`.

## Décisions / points ouverts
- Tables BD en français (demande projet) : `clients`, `reservations`, `lignes_reservation`.
- `trajet_id` et `utilisateur_id` sans FK pour l'instant (tables Ismael non livrées) ; FK à ajouter par migration ultérieure.
- Suppression client : recommandation `RESTRICT` (historique conservé) ; à confirmer en synchro.
- Source de vérité exécutable : migrations Runway ; `sql/schema.sql` est un miroir livrable ; `scripts/init_db.php` initialise depuis `sql/schema.sql` + seeds.
