<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$c = (isset($category) && is_array($category)) ? $category : [];
$id = (int) ($c['id'] ?? 0);
$nom = (string) ($c['nom'] ?? '');
$count = isset($tripCount) ? (int) $tripCount : 0;
$csrf = isset($csrf_token) ? (string) $csrf_token : '';
$formToken = isset($formToken) ? (string) $formToken : '';
$title = "Supprimer la catégorie — RideM'lamina";
?>
<div class="card" style="max-width: 720px;">
    <p class="muted"><a href="<?= $e($base) ?>categories">← Retour à la liste</a></p>
    <h1>Supprimer la catégorie</h1>

    <p>Vous êtes sur le point de supprimer la catégorie <strong><?= $e($nom) ?></strong>.</p>

    <?php if ($count > 0): ?>
        <div class="flash flash-error" role="alert">
            <span class="flash-title">Suppression impossible :</span>
            <span class="flash-message">cette catégorie contient <?= $e((string) $count) ?> trajet(s). Modifiez ou supprimez ces trajets avant de continuer.</span>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="<?= $e($base . 'trajets?' . http_build_query(['categorie_id' => $id])) ?>">Voir les trajets</a>
            <a class="btn btn-secondary" href="<?= $e($base) ?>categories">Retour à la liste</a>
        </div>
    <?php else: ?>
        <div class="flash flash-error" role="alert">
            <span class="flash-title">Attention :</span>
            <span class="flash-message">cette action est définitive. La catégorie sera supprimée de manière permanente.</span>
        </div>

        <form method="post" action="<?= $e($base . 'categories/' . $id . '/supprimer') ?>">
            <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
            <input type="hidden" name="form_token" value="<?= $e($formToken) ?>">
            <div class="actions">
                <button class="btn btn-danger" type="submit">Confirmer la suppression</button>
                <a class="btn btn-secondary" href="<?= $e($base) ?>categories">Annuler</a>
            </div>
        </form>
    <?php endif; ?>
</div>
