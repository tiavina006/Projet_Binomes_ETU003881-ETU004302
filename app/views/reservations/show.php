<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$r = (isset($reservation) && is_array($reservation)) ? $reservation : [];
$lines = (isset($lines) && is_array($lines)) ? $lines : [];
$id = (int) ($r['id'] ?? 0);
$clientId = (int) ($r['client_id'] ?? 0);
$clientName = trim((string) ($r['client_prenom'] ?? '') . ' ' . (string) ($r['client_nom'] ?? ''));
$phone = (string) ($r['client_telephone'] ?? '');
$email = (string) ($r['client_courriel'] ?? '');
$statut = (string) ($r['statut'] ?? '');
$notes = (string) ($r['notes'] ?? '');
$montant = (int) ($r['montant_total_centimes'] ?? 0);
$creeLe = (string) ($r['cree_le'] ?? '');
$modifieLe = (string) ($r['modifie_le'] ?? '');
$seats = isset($seats) ? (int) $seats : 0;
$computedTotal = isset($computedTotal) ? (int) $computedTotal : 0;
$returnTo = isset($returnTo) ? (string) $returnTo : '';
$title = 'Réservation #' . $id . " — RideM'lamina";

$statusLabels = [
    'en_attente' => 'En attente',
    'confirmee' => 'Confirmée',
    'annulee' => 'Annulée',
    'payee' => 'Payée',
];
$statusClasses = [
    'en_attente' => 'badge-muted',
    'confirmee' => 'badge-success',
    'annulee' => 'badge-danger',
    'payee' => 'badge-success',
];
$statutLabel = $statusLabels[$statut] ?? $statut;
$statutClass = $statusClasses[$statut] ?? 'badge-muted';
$isCancelled = $statut === 'annulee';

$returnParam = $returnTo !== '' ? '?' . http_build_query(['return_to' => $returnTo]) : '';
$listUrl = $base . 'reservations' . ($returnTo !== '' ? '?' . $returnTo : '');
$showUrl = $base . 'reservations/' . $id . $returnParam;
$cancelUrl = $base . 'reservations/' . $id . '/annuler' . $returnParam;
$deleteUrl = $base . 'reservations/' . $id . '/supprimer' . $returnParam;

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
?>
<div class="card">
    <p class="muted"><a href="<?= $e($listUrl) ?>">← Retour à la liste des réservations</a></p>
    <div class="page-heading">
        <div>
            <h1 style="margin-bottom:4px;">Réservation #<?= $e((string) $id) ?></h1>
            <p class="muted" style="margin:0;">
                <span class="badge <?= $e($statutClass) ?>"><?= $e($statutLabel) ?></span>
                · Créée le <?= $e($formatDate($creeLe)) ?>
            </p>
        </div>
        <div class="actions">
            <?php if (!$isCancelled): ?>
                <a class="btn btn-secondary" href="<?= $e($cancelUrl) ?>">Annuler la réservation</a>
            <?php endif; ?>
            <a class="btn btn-danger" href="<?= $e($deleteUrl) ?>">Supprimer</a>
        </div>
    </div>

    <div class="detail-grid">
        <div>
            <div class="muted detail-label">Voyageur</div>
            <div>
                <strong>
                    <a href="<?= $e($base . 'voyageurs/' . $clientId) ?>">
                        <?= $e($clientName !== '' ? $clientName : 'Voyageur #' . $clientId) ?>
                    </a>
                </strong>
                <?php if ($phone !== ''): ?><div class="muted detail-hint"><?= $e($phone) ?></div><?php endif; ?>
                <?php if ($email !== ''): ?><div class="muted detail-hint"><?= $e($email) ?></div><?php endif; ?>
            </div>
        </div>
        <div>
            <div class="muted detail-label">Statut</div>
            <div><span class="badge <?= $e($statutClass) ?>"><?= $e($statutLabel) ?></span></div>
        </div>
        <div>
            <div class="muted detail-label">Places</div>
            <div><strong><?= $e((string) $seats) ?></strong></div>
        </div>
        <div>
            <div class="muted detail-label">Montant total</div>
            <div><strong><?= $e($formatMoney($montant)) ?></strong></div>
        </div>
        <div>
            <div class="muted detail-label">Créée le</div>
            <div><?= $e($formatDate($creeLe)) ?></div>
        </div>
        <div>
            <div class="muted detail-label">Modifiée le</div>
            <div><?= $e($formatDate($modifieLe)) ?></div>
        </div>
    </div>

    <?php if ($notes !== ''): ?>
        <div style="margin-top:16px;">
            <div class="muted detail-label">Notes</div>
            <p style="margin:4px 0 0; white-space:pre-line;"><?= $e($notes) ?></p>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Lignes de réservation</h2>

    <?php if (count($lines) === 0): ?>
        <div class="empty-state">
            <p style="margin:0;"><strong>Aucune ligne enregistrée.</strong></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Trajet</th>
                        <th>Départ</th>
                        <th>Prix unitaire</th>
                        <th>Places</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lines as $line): ?>
                        <?php
                        $trajetId = (int) ($line['trajet_id'] ?? 0);
                        $origine = (string) ($line['origine'] ?? '');
                        $destination = (string) ($line['destination'] ?? '');
                        $dateDepart = (string) ($line['date_depart'] ?? '');
                        $unitPrice = (int) ($line['prix_unitaire_centimes'] ?? 0);
                        $quantity = (int) ($line['quantite'] ?? 0);
                        $lineTotal = (int) ($line['total_ligne_centimes'] ?? 0);
                        ?>
                        <tr>
                            <td>
                                <?php if ($trajetId > 0 && $origine !== '' && $destination !== ''): ?>
                                    <a href="<?= $e($base . 'trajets/' . $trajetId) ?>"><strong><?= $e($origine) ?> → <?= $e($destination) ?></strong></a>
                                <?php else: ?>
                                    <span class="muted">Trajet supprimé</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $e($formatDate($dateDepart)) ?></td>
                            <td><?= $e($formatMoney($unitPrice)) ?></td>
                            <td><?= $e((string) $quantity) ?></td>
                            <td><strong><?= $e($formatMoney($lineTotal)) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3">Total</th>
                        <th><?= $e((string) $seats) ?></th>
                        <th><?= $e($formatMoney($computedTotal)) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Historique des statuts</h2>
    <?php $history = (isset($history) && is_array($history)) ? $history : []; ?>
    <?php if (count($history) === 0): ?>
        <div class="empty-state">
            <p style="margin:0;"><strong>Aucun historique pour cette réservation.</strong></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Ancien statut</th>
                        <th>Nouveau statut</th>
                        <th>Utilisateur</th>
                        <th>Commentaire</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $h): ?>
                        <?php
                        $oldStatus = (string) ($h['ancien_statut'] ?? '');
                        $newStatus = (string) ($h['nouveau_statut'] ?? '');
                        $oldLabel = $oldStatus === '' ? '—' : ($statusLabels[$oldStatus] ?? $oldStatus);
                        $newLabel = $statusLabels[$newStatus] ?? $newStatus;
                        $userName = (string) ($h['utilisateur_nom'] ?? '');
                        $comment = (string) ($h['commentaire'] ?? '');
                        $createdAt = (string) ($h['cree_le'] ?? '');
                        ?>
                        <tr>
                            <td><?= $e($formatDate($createdAt)) ?></td>
                            <td><?= $e($oldLabel) ?></td>
                            <td><span class="badge <?= $e($statusClasses[$newStatus] ?? 'badge-muted') ?>"><?= $e($newLabel) ?></span></td>
                            <td><?= $userName !== '' ? $e($userName) : '<span class="muted">—</span>' ?></td>
                            <td><?= $comment !== '' ? $e($comment) : '<span class="muted">—</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
