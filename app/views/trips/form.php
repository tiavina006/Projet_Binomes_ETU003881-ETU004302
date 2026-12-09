<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$modeValue = isset($mode) ? (string) $mode : 'create';
$isEdit = $modeValue === 'edit';
$t = (isset($trip) && is_array($trip)) ? $trip : [];
$categoryOptions = (isset($categories) && is_array($categories)) ? $categories : [];
$errs = (isset($errors) && is_array($errors)) ? $errors : [];
$action = isset($formAction) ? (string) $formAction : ($base . 'trajets');
$csrf = isset($csrf_token) ? (string) $csrf_token : '';
$formToken = isset($formToken) ? (string) $formToken : '';
$title = $isEdit ? "Modifier le trajet — RideM'lamina" : "Nouveau trajet — RideM'lamina";

$field = function (string $name) use ($t): string {
    return isset($t[$name]) ? (string) $t[$name] : '';
};
$err = function (string $name) use ($errs): string {
    return isset($errs[$name]) ? (string) $errs[$name] : '';
};
$hasErr = function (string $name) use ($errs): bool {
    return !empty($errs[$name]);
};
?>
<div class="card" style="max-width: 820px;">
    <p class="muted"><a href="<?= $e($base) ?>trajets">← Retour à la liste</a></p>
    <h1><?= $isEdit ? 'Modifier le trajet' : 'Nouveau trajet' ?></h1>
    <p class="muted">Les champs marqués d'un * sont obligatoires.</p>

    <?php if (count($errs) > 0): ?>
        <div class="flash flash-error" role="alert">
            <span class="flash-title">Erreur :</span>
            <span class="flash-message">Veuillez corriger les champs indiqués ci-dessous.</span>
        </div>
    <?php endif; ?>

    <?php if (count($categoryOptions) === 0): ?>
        <div class="flash flash-error" role="alert">
            <span class="flash-title">Aucune catégorie disponible :</span>
            <span class="flash-message">créez d'abord une catégorie (axe routier) avant d'ajouter un trajet.</span>
        </div>
        <div class="actions">
            <a class="btn btn-primary" href="<?= $e($base) ?>categories/nouveau">Créer une catégorie</a>
            <a class="btn btn-secondary" href="<?= $e($base) ?>trajets">Annuler</a>
        </div>
    <?php else: ?>
        <form method="post" action="<?= $e($action) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
            <input type="hidden" name="form_token" value="<?= $e($formToken) ?>">

            <div class="field <?= $hasErr('categorie_id') ? 'has-error' : '' ?>">
                <label for="categorie_id">Catégorie (axe) *</label>
                <select id="categorie_id" name="categorie_id" required>
                    <option value="">— Sélectionner —</option>
                    <?php foreach ($categoryOptions as $cat): ?>
                        <?php $catId = (string) ($cat['id'] ?? ''); ?>
                        <option value="<?= $e($catId) ?>" <?= $catId === $field('categorie_id') ? 'selected' : '' ?>>
                            <?= $e((string) ($cat['nom'] ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($hasErr('categorie_id')): ?><div class="field-error"><?= $e($err('categorie_id')) ?></div><?php endif; ?>
            </div>

            <div class="form-grid">
                <div class="field <?= $hasErr('origine') ? 'has-error' : '' ?>">
                    <label for="origine">Origine *</label>
                    <input id="origine" name="origine" type="text" maxlength="100" required value="<?= $e($field('origine')) ?>" placeholder="Ex. Antananarivo">
                    <?php if ($hasErr('origine')): ?><div class="field-error"><?= $e($err('origine')) ?></div><?php endif; ?>
                </div>

                <div class="field <?= $hasErr('destination') ? 'has-error' : '' ?>">
                    <label for="destination">Destination *</label>
                    <input id="destination" name="destination" type="text" maxlength="100" required value="<?= $e($field('destination')) ?>" placeholder="Ex. Mahajanga">
                    <?php if ($hasErr('destination')): ?><div class="field-error"><?= $e($err('destination')) ?></div><?php endif; ?>
                </div>
            </div>

            <div class="form-grid">
                <div class="field <?= $hasErr('date_depart') ? 'has-error' : '' ?>">
                    <label for="date_depart">Date et heure de départ *</label>
                    <input id="date_depart" name="date_depart" type="datetime-local" required value="<?= $e($field('date_depart')) ?>">
                    <?php if ($hasErr('date_depart')): ?><div class="field-error"><?= $e($err('date_depart')) ?></div><?php endif; ?>
                </div>

                <div class="field <?= $hasErr('prix_ariary') ? 'has-error' : '' ?>">
                    <label for="prix_ariary">Prix (Ariary) *</label>
                    <input id="prix_ariary" name="prix_ariary" type="number" min="0" step="0.01" required value="<?= $e($field('prix_ariary')) ?>" placeholder="Ex. 25000">
                    <div class="field-hint">Le prix est stocké en centimes.</div>
                    <?php if ($hasErr('prix_ariary')): ?><div class="field-error"><?= $e($err('prix_ariary')) ?></div><?php endif; ?>
                </div>
            </div>

            <div class="form-grid">
                <div class="field <?= $hasErr('places_total') ? 'has-error' : '' ?>">
                    <label for="places_total">Nombre total de places *</label>
                    <input id="places_total" name="places_total" type="number" min="0" step="1" required value="<?= $e($field('places_total')) ?>" placeholder="Ex. 18">
                    <?php if ($hasErr('places_total')): ?><div class="field-error"><?= $e($err('places_total')) ?></div><?php endif; ?>
                </div>

                <div class="field <?= $hasErr('places_disponibles') ? 'has-error' : '' ?>">
                    <label for="places_disponibles">Places disponibles</label>
                    <input id="places_disponibles" name="places_disponibles" type="number" min="0" step="1" value="<?= $e($field('places_disponibles')) ?>" placeholder="Laisser vide = total">
                    <div class="field-hint">Laissez vide pour utiliser le nombre total de places.</div>
                    <?php if ($hasErr('places_disponibles')): ?><div class="field-error"><?= $e($err('places_disponibles')) ?></div><?php endif; ?>
                </div>
            </div>

            <div class="actions">
                <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer le trajet' ?></button>
                <a class="btn btn-secondary" href="<?= $e($base) . ($isEdit && !empty($t['id']) ? 'trajets/' . (int) $t['id'] : 'trajets') ?>">Annuler</a>
            </div>
        </form>
    <?php endif; ?>
</div>
