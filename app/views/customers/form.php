<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$modeValue = isset($mode) ? (string) $mode : 'create';
$isEdit = $modeValue === 'edit';
$c = (isset($customer) && is_array($customer)) ? $customer : [];
$errs = (isset($errors) && is_array($errors)) ? $errors : [];
$action = isset($formAction) ? (string) $formAction : ($base . 'voyageurs');
$csrf = isset($csrf_token) ? (string) $csrf_token : '';
$title = $isEdit ? "Modifier le voyageur — RideM'lamina" : "Nouveau voyageur — RideM'lamina";
$returnTo = isset($returnTo) ? (string) $returnTo : '';
$listUrl = $base . 'voyageurs' . ($returnTo !== '' ? '?' . $returnTo : '');
$returnParam = $returnTo !== '' ? '?' . http_build_query(['return_to' => $returnTo]) : '';
$cancelUrl = $isEdit && !empty($c['id'])
    ? $base . 'voyageurs/' . (int) $c['id'] . $returnParam
    : $listUrl;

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
    <p class="muted"><a href="<?= $e($listUrl) ?>">← Retour à la liste</a></p>
    <h1><?= $isEdit ? 'Modifier le voyageur' : 'Nouveau voyageur' ?></h1>
    <p class="muted">Les champs marqués d'un * sont obligatoires.</p>

    <?php if (count($errs) > 0): ?>
        <div class="flash flash-error" role="alert">
            <span class="flash-title">Erreur :</span>
            <span class="flash-message">Veuillez corriger les champs indiqués ci-dessous.</span>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= $e($action) ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
        <input type="hidden" name="return_to" value="<?= $e($returnTo) ?>">

        <div class="field <?= $hasErr('prenom') ? 'has-error' : '' ?>">
            <label for="prenom">Prénom *</label>
            <input id="prenom" name="prenom" type="text" maxlength="100" required value="<?= $e($field('prenom')) ?>" autocomplete="given-name">
            <?php if ($hasErr('prenom')): ?><div class="field-error"><?= $e($err('prenom')) ?></div><?php endif; ?>
        </div>

        <div class="field <?= $hasErr('nom') ? 'has-error' : '' ?>">
            <label for="nom">Nom *</label>
            <input id="nom" name="nom" type="text" maxlength="100" required value="<?= $e($field('nom')) ?>" autocomplete="family-name">
            <?php if ($hasErr('nom')): ?><div class="field-error"><?= $e($err('nom')) ?></div><?php endif; ?>
        </div>

        <div class="field <?= $hasErr('telephone') ? 'has-error' : '' ?>">
            <label for="telephone">Téléphone *</label>
            <input id="telephone" name="telephone" type="text" maxlength="30" required value="<?= $e($field('telephone')) ?>" autocomplete="tel" placeholder="Ex. 034 01 000 01">
            <div class="field-hint">Le numéro doit être unique.</div>
            <?php if ($hasErr('telephone')): ?><div class="field-error"><?= $e($err('telephone')) ?></div><?php endif; ?>
        </div>

        <div class="field <?= $hasErr('courriel') ? 'has-error' : '' ?>">
            <label for="courriel">Courriel</label>
            <input id="courriel" name="courriel" type="email" maxlength="150" value="<?= $e($field('courriel')) ?>" autocomplete="email">
            <?php if ($hasErr('courriel')): ?><div class="field-error"><?= $e($err('courriel')) ?></div><?php endif; ?>
        </div>

        <div class="field <?= $hasErr('adresse') ? 'has-error' : '' ?>">
            <label for="adresse">Adresse</label>
            <input id="adresse" name="adresse" type="text" maxlength="255" value="<?= $e($field('adresse')) ?>" autocomplete="street-address">
            <?php if ($hasErr('adresse')): ?><div class="field-error"><?= $e($err('adresse')) ?></div><?php endif; ?>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer le voyageur' ?></button>
            <a class="btn btn-secondary" href="<?= $e($cancelUrl) ?>">Annuler</a>
        </div>
    </form>
</div>
