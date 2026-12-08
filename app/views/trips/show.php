<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$t = (isset($trip) && is_array($trip)) ? $trip : [];
$lines = (isset($reservationLines) && is_array($reservationLines)) ? $reservationLines : [];
$id = (int) ($t['id'] ?? 0);
$origine = (string) ($t['origine'] ?? '');
$destination = (string) ($t['destination'] ?? '');
$categoryName = (string) ($t['categorie_nom'] ?? '');
$categoryDescription = (string) ($t['categorie_description'] ?? '');
$dateDepart = (string) ($t['date_depart'] ?? '');
$prix = (int) ($t['prix_centimes'] ?? 0);
$placesTotal = (int) ($t['places_total'] ?? 0);
$placesDispo = (int) ($t['places_disponibles'] ?? 0);
$createdAt = (string) ($t['cree_le'] ?? '');
$modifiedAt = (string) ($t['modifie_le'] ?? '');
$reservationCount = isset($reservationCount) ? (int) $reservationCount : 0;
$seatsBooked = isset($seatsBooked) ? (int) $seatsBooked : 0;
$revenue = isset($revenue) ? (int) $revenue : 0;
$title = $origine . ' → ' . $destination . " — Trajet";

$formatDate = function (string $value): string {
    $ts = strtotime(str_replace('T', ' ', $value));
    return $ts === false ? $value : date('d/m/Y à H:i', $ts);
};
$formatMoney = function (int $cents): string {
    return number_format($cents / 100, 0, ',', ' ') . ' Ar';
};
$statusLabels = [
    'en_attente' => 'En attente',
    'confirmee' => 'Confirmée',
    'annulee' => 'Annulée',
    'payee' => 'Payée',
];
?>
<div class="card">
    <p class="muted"><a href="<?= $e($base) ?>trajets">← Retour à la liste des trajets</a></p>
    <div class="page-heading">
        <div>
            <h1 style="margin-bottom:4px;"><?= $e($origine) ?> → <?= $e($destination) ?></h1>
            <p class="muted" style="margin:0;">Trajet #<?= $e((string) $id) ?> · <?= $e($categoryName) ?></p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="<?= $e($base . 'trajets/' . $id . '/modifier') ?>">Modifier</a>
            <a class="btn btn-danger" href="<?= $e($base . 'trajets/' . $id . '/supprimer') ?>">Supprimer</a>
        </div>
    </div>

    <div class="detail-grid">
        <div>
            <div class="muted detail-label">Départ</div>
            <div><strong><?= $e($formatDate($dateDepart)) ?></strong></div>
        </div>
        <div>
            <div class="muted detail-label">Prix</div>
            <div><strong><?= $e($formatMoney($prix)) ?></strong></div>
        </div>
        <div>
            <div class="muted detail-label">Places</div>
            <div>
                <strong><?= $e((string) $placesDispo) ?> disponibles</strong>
                <span class="muted"> / <?= $e((string) $placesTotal) ?> au total</span>
            </div>
        </div>
        <div>
            <div class="muted detail-label">Catégorie</div>
            <div>
                <strong><?= $e($categoryName) ?></strong>
                <?php if ($categoryDescription !== ''): ?>
                    <div class="muted detail-hint"><?= $e($categoryDescription) ?></div>
                <?php endif; ?>
            </div>
        </div>
        <div>
            <div class="muted detail-label">Créé le</div>
            <div><?= $createdAt !== '' ? $e($createdAt) : '<span class="muted">—</span>' ?></div>
        </div>
        <div>
            <div class="muted detail-label">Modifié le</div>
            <div><?= $modifiedAt !== '' ? $e($modifiedAt) : '<span class="muted">—</span>' ?></div>
        </div>
    </div>
</div>

<div class="card">
    <h2>Réservations liées à ce trajet</h2>
    <div class="stats-grid">
        <div class="stat">
            <div class="stat-value"><?= $e((string) $reservationCount) ?></div>
            <div class="stat-label">Réservation(s)</div>
        </div>
        <div class="stat">
            <div class="stat-value"><?= $e((string) $seatsBooked) ?></div>
            <div class="stat-label">Place(s) réservée(s)</div>
        </div>
        <div class="stat">
            <div class="stat-value"><?= $e($formatMoney($revenue)) ?></div>
            <div class="stat-label">Montant des lignes</div>
        </div>
    </div>

    <?php if (count($lines) === 0): ?>
        <div class="empty-state">
            <p style="margin:0;"><strong>Aucune réservation pour ce trajet.</strong></p>
            <p class="muted" style="margin-bottom:0;">Les réservations apparaîtront ici dès qu'un voyageur réservera ce départ.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Réservation</th>
                        <th>Voyageur</th>
                        <th>Téléphone</th>
                        <th>Statut</th>
                        <th>Places</th>
                        <th>Montant ligne</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lines as $line): ?>
                        <?php
                        $reservationId = (int) ($line['reservation_id'] ?? 0);
                        $clientId = (int) ($line['client_id'] ?? 0);
                        $clientName = trim((string) ($line['client_prenom'] ?? '') . ' ' . (string) ($line['client_nom'] ?? ''));
                        $phone = (string) ($line['client_telephone'] ?? '');
                        $statut = (string) ($line['statut'] ?? '');
                        $statutLabel = $statusLabels[$statut] ?? $statut;
                        $quantity = (int) ($line['quantite'] ?? 0);
                        $lineTotal = (int) ($line['total_ligne_centimes'] ?? 0);
                        $reservedAt = (string) ($line['reservation_cree_le'] ?? '');
                        ?>
                        <tr>
                            <td>#<?= $e((string) $reservationId) ?></td>
                            <td>
                                <a href="<?= $e($base . 'voyageurs/' . $clientId) ?>"><?= $e($clientName) ?></a>
                            </td>
                            <td><?= $e($phone) ?></td>
                            <td><?= $e($statutLabel) ?></td>
                            <td><?= $e((string) $quantity) ?></td>
                            <td><?= $e($formatMoney($lineTotal)) ?></td>
                            <td><?= $reservedAt !== '' ? $e($formatDate($reservedAt)) : '<span class="muted">—</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
