<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$c = (isset($customer) && is_array($customer)) ? $customer : [];
$id = (int) ($c['id'] ?? 0);
$nomComplet = trim((string) ($c['prenom'] ?? '') . ' ' . (string) ($c['nom'] ?? ''));
$count = isset($reservationCount) ? (int) $reservationCount : 0;
$csrf = isset($csrf_token) ? (string) $csrf_token : '';
$title = "Supprimer le voyageur — RideM'lamina";
?>
<div class="card" style="max-width: 720px;">
    <p class="muted"><a href="<?= $e($base . 'voyageurs/' . $id) ?>">← Retour à la fiche</a></p>
    <h1>Supprimer le voyageur</h1>

    <p>Vous êtes sur le point de supprimer le voyageur <strong><?= $e($nomComplet) ?></strong>.</p>

    <?php if ($count > 0): ?>
        <div class="flash flash-error" role="alert">
            <span class="flash-title">Suppression impossible :</span>
            <span class="flash-message">ce voyageur possède <?= $e((string) $count) ?> réservation(s). Supprimez ou réaffectez ses réservations avant de pouvoir le supprimer.</span>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="<?= $e($base . 'voyageurs/' . $id) ?>">Retour à la fiche</a>
        </div>
    <?php else: ?>
        <div class="flash flash-error" role="alert">
            <span class="flash-title">Attention :</span>
            <span class="flash-message">cette action est définitive. Le voyageur sera supprimé de manière permanente.</span>
        </div>

        <form method="post" action="<?= $e($base . 'voyageurs/' . $id . '/supprimer') ?>">
            <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
            <div class="actions">
                <button class="btn btn-danger" type="submit">Confirmer la suppression</button>
                <a class="btn btn-secondary" href="<?= $e($base . 'voyageurs/' . $id) ?>">Annuler</a>
            </div>
        </form>
    <?php endif; ?>
</div>
