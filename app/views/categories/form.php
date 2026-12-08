<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$modeValue = isset($mode) ? (string) $mode : 'create';
$isEdit = $modeValue === 'edit';
$c = (isset($category) && is_array($category)) ? $category : [];
$errs = (isset($errors) && is_array($errors)) ? $errors : [];
$action = isset($formAction) ? (string) $formAction : ($base . 'categories');
$csrf = isset($csrf_token) ? (string) $csrf_token : '';
$formToken = isset($formToken) ? (string) $formToken : '';
$title = $isEdit ? "Modifier la catégorie — RideM'lamina" : "Nouvelle catégorie — RideM'lamina";

$field = function (string $name) use ($c): string {
    return isset($c[$name]) ? (string) $c[$name] : '';
};
$err = function (string $name) use ($errs): string {
    return isset($errs[$name]) ? (string) $errs[$name] : '';
};
$hasErr = function (string $name) use ($errs): bool {
    return !empty($errs[$name]);
};
?>
<div class="card" style="max-width: 760px;">
    <p class="muted"><a href="<?= $e($base) ?>categories">← Retour à la liste</a></p>
    <h1><?= $isEdit ? 'Modifier la catégorie' : 'Nouvelle catégorie' ?></h1>
    <p class="muted">Les champs marqués d'un * sont obligatoires.</p>

    <?php if (count($errs) > 0): ?>
        <div class="flash flash-error" role="alert">
            <span class="flash-title">Erreur :</span>
            <span class="flash-message">Veuillez corriger les champs indiqués ci-dessous.</span>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= $e($action) ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
        <input type="hidden" name="form_token" value="<?= $e($formToken) ?>">

        <div class="field <?= $hasErr('nom') ? 'has-error' : '' ?>">
            <label for="nom">Nom de l'axe *</label>
            <input id="nom" name="nom" type="text" maxlength="100" required value="<?= $e($field('nom')) ?>" placeholder="Ex. RN7">
            <div class="field-hint">Le nom doit être unique (ex. RN7, RN4).</div>
            <?php if ($hasErr('nom')): ?><div class="field-error"><?= $e($err('nom')) ?></div><?php endif; ?>
        </div>

        <div class="field <?= $hasErr('description') ? 'has-error' : '' ?>">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3" maxlength="500"><?= $e($field('description')) ?></textarea>
            <div class="field-hint">Ex. Axe Antananarivo – Toliara.</div>
            <?php if ($hasErr('description')): ?><div class="field-error"><?= $e($err('description')) ?></div><?php endif; ?>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer la catégorie' ?></button>
            <a class="btn btn-secondary" href="<?= $e($base) ?>categories">Annuler</a>
        </div>
    </form>
</div>
