<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$r = (isset($reservation) && is_array($reservation)) ? $reservation : [];
$lines = (isset($lines) && is_array($lines)) ? $lines : [];
$id = (int) ($r['id'] ?? 0);
$clientName = trim((string) ($r['client_prenom'] ?? '') . ' ' . (string) ($r['client_nom'] ?? ''));
$statut = (string) ($r['statut'] ?? '');
$isCancelled = $statut === 'annulee';
$montant = (int) ($r['montant_total_centimes'] ?? 0);
$csrf = isset($csrf_token) ? (string) $csrf_token : '';
$formToken = isset($formToken) ? (string) $formToken : '';
$returnTo = isset($returnTo) ? (string) $returnTo : '';
$title = 'Supprimer la réservation #' . $id . " — RideM'lamina";

$returnParam = $returnTo !== '' ? '?' . http_build_query(['return_to' => $returnTo]) : '';
$showUrl = $base . 'reservations/' . $id . $returnParam;

$seats = 0;
foreach ($lines as $line) {
    $seats += (int) ($line['quantite'] ?? 0);
}
$formatMoney = function (int $cents): string {
    return number_format($cents / 100, 0, ',', ' ') . ' Ar';
};
?>
<div class="card" style="max-width: 720px;">
    <p class="muted"><a href="<?= $e($showUrl) ?>">← Retour à la fiche</a></p>
    <h1>Supprimer la réservation #<?= $e((string) $id) ?></h1>

    <p>
        Vous êtes sur le point de supprimer définitivement la réservation de
        <strong><?= $e($clientName !== '' ? $clientName : 'Voyageur #' . (int) ($r['client_id'] ?? 0)) ?></strong>
        (<strong><?= $e((string) $seats) ?> place(s)</strong>, <?= $e($formatMoney($montant)) ?>).
    </p>

    <div class="flash flash-error" role="alert">
        <span class="flash-title">Attention :</span>
        <span class="flash-message">
            la réservation sera déplacée dans la corbeille (suppression logique) et restera restaurable.
            <?php if (!$isCancelled): ?>
                Les places seront remises à disposition sur les trajets concernés et le statut passera à « Annulée ».
            <?php else: ?>
                Cette réservation étant déjà annulée, aucune place ne sera remise à disposition.
            <?php endif; ?>
        </span>
    </div>

    <form method="post" action="<?= $e($base . 'reservations/' . $id . '/supprimer') ?>">
        <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
        <input type="hidden" name="form_token" value="<?= $e($formToken) ?>">
        <input type="hidden" name="return_to" value="<?= $e($returnTo) ?>">
        <div class="actions">
            <button class="btn btn-danger" type="submit">Confirmer la suppression</button>
            <a class="btn btn-secondary" href="<?= $e($showUrl) ?>">Annuler</a>
        </div>
    </form>
</div>
