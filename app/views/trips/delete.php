<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$t = (isset($trip) && is_array($trip)) ? $trip : [];
$id = (int) ($t['id'] ?? 0);
$origine = (string) ($t['origine'] ?? '');
$destination = (string) ($t['destination'] ?? '');
$dateDepart = (string) ($t['date_depart'] ?? '');
$count = isset($lineCount) ? (int) $lineCount : 0;
$csrf = isset($csrf_token) ? (string) $csrf_token : '';
$formToken = isset($formToken) ? (string) $formToken : '';
$title = "Supprimer le trajet — RideM'lamina";

$ts = strtotime(str_replace('T', ' ', $dateDepart));
$dateLabel = $ts === false ? $dateDepart : date('d/m/Y à H:i', $ts);
?>
<div class="card" style="max-width: 720px;">
    <p class="muted"><a href="<?= $e($base . 'trajets/' . $id) ?>">← Retour à la fiche</a></p>
    <h1>Supprimer le trajet</h1>

    <p>
        Vous êtes sur le point de supprimer le trajet
        <strong><?= $e($origine) ?> → <?= $e($destination) ?></strong>
        du <strong><?= $e($dateLabel) ?></strong>.
    </p>

    <?php if ($count > 0): ?>
        <div class="flash flash-error" role="alert">
            <span class="flash-title">Suppression impossible :</span>
            <span class="flash-message">ce trajet possède <?= $e((string) $count) ?> ligne(s) de réservation. Annulez ou réaffectez ces réservations avant de continuer.</span>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="<?= $e($base . 'trajets/' . $id) ?>">Retour à la fiche</a>
            <a class="btn btn-secondary" href="<?= $e($base) ?>trajets">Retour à la liste</a>
        </div>
    <?php else: ?>
        <div class="flash flash-error" role="alert">
            <span class="flash-title">Attention :</span>
            <span class="flash-message">cette action est définitive. Le trajet sera supprimé de manière permanente.</span>
        </div>

        <form method="post" action="<?= $e($base . 'trajets/' . $id . '/supprimer') ?>">
            <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
            <input type="hidden" name="form_token" value="<?= $e($formToken) ?>">
            <div class="actions">
                <button class="btn btn-danger" type="submit">Confirmer la suppression</button>
                <a class="btn btn-secondary" href="<?= $e($base . 'trajets/' . $id) ?>">Annuler</a>
            </div>
        </form>
    <?php endif; ?>
</div>
