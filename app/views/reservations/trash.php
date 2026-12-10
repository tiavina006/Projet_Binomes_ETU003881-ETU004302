<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$csrf = isset($csrf_token) ? (string) $csrf_token : '';
$items = (isset($reservations) && is_array($reservations)) ? $reservations : [];
$pagination = (isset($pagination) && is_array($pagination)) ? $pagination : [];
$title = "Corbeille des réservations — RideM'lamina";

$statusLabels = [
    'en_attente' => 'En attente',
    'confirmee' => 'Confirmée',
    'annulee' => 'Annulée',
    'payee' => 'Payée',
];
$formatDate = function (string $value): string {
    if ($value === '') {
        return '—';
    }
    $ts = strtotime(str_replace('T', ' ', $value));
    return $ts === false ? $value : date('d/m/Y à H:i', $ts);
};
$formatMoney = function (int $cents): string {
    return number_format($cents / 100, 0, ',', ' ') . ' Ar';
};
$paginationBase = $base . 'reservations/corbeille';
$paginationQuery = [];
?>
<div class="card">
    <div class="page-heading">
        <div>
            <p class="muted" style="margin:0 0 6px;"><a href="<?= $e($base) ?>reservations">← Retour aux réservations</a></p>
            <h1 style="margin-bottom:4px;">Corbeille des réservations</h1>
            <p class="muted" style="margin:0;">Les réservations supprimées peuvent être restaurées si les places sont encore disponibles.</p>
        </div>
    </div>

    <?php if (count($items) === 0): ?>
        <div class="empty-state">
            <p style="margin:0;"><strong>La corbeille est vide.</strong></p>
            <p class="muted" style="margin-bottom:0;">Aucune réservation supprimée.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Réservation</th>
                        <th>Voyageur</th>
                        <th>Statut</th>
                        <th>Places</th>
                        <th>Montant</th>
                        <th>Supprimée le</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $r): ?>
                        <?php
                        $id = (int) ($r['id'] ?? 0);
                        $clientName = trim((string) ($r['client_prenom'] ?? '') . ' ' . (string) ($r['client_nom'] ?? ''));
                        $statut = (string) ($r['statut'] ?? '');
                        $statutLabel = $statusLabels[$statut] ?? $statut;
                        ?>
                        <tr>
                            <td><strong>#<?= $e((string) $id) ?></strong></td>
                            <td><?= $e($clientName !== '' ? $clientName : 'Voyageur supprimé') ?></td>
                            <td><span class="badge badge-muted"><?= $e($statutLabel) ?></span></td>
                            <td><?= $e((string) ((int) ($r['places'] ?? 0))) ?></td>
                            <td><?= $e($formatMoney((int) ($r['montant_total_centimes'] ?? 0))) ?></td>
                            <td><?= $e($formatDate((string) ($r['deleted_at'] ?? ''))) ?></td>
                            <td>
                                <form method="post" action="<?= $e($base . 'reservations/' . $id . '/restaurer') ?>">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
                                    <button class="btn btn-secondary" type="submit">Restaurer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php require __DIR__ . '/../_pagination.php'; ?>
    <?php endif; ?>
</div>
