<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$items = (isset($reservations) && is_array($reservations)) ? $reservations : [];
$filters = (isset($filters) && is_array($filters)) ? $filters : [];
$sort = isset($sort) ? (string) $sort : 'date';
$dir = isset($dir) ? (string) $dir : 'desc';
$q = (string) ($filters['q'] ?? '');
$statutFilter = (string) ($filters['statut'] ?? '');
$dateFilter = (string) ($filters['date'] ?? '');
$pagination = (isset($pagination) && is_array($pagination)) ? $pagination : [];
$returnTo = isset($returnTo) ? (string) $returnTo : '';
$hasFilters = $q !== '' || $statutFilter !== '' || $dateFilter !== '';
$title = "Réservations — RideM'lamina";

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
$listParams = array_filter(
    ['q' => $q, 'statut' => $statutFilter, 'date' => $dateFilter, 'sort' => $sort, 'dir' => $dir],
    function (string $value): bool {
        return $value !== '';
    }
);
$withReturn = function (string $url) use ($returnTo): string {
    if ($returnTo === '') {
        return $url;
    }
    return $url . (strpos($url, '?') === false ? '?' : '&') . http_build_query(['return_to' => $returnTo]);
};
$sortUrl = function (string $column) use ($base, $listParams, $sort, $dir): string {
    $nextDir = ($sort === $column && $dir === 'asc') ? 'desc' : 'asc';
    return $base . 'reservations?' . http_build_query(array_merge($listParams, ['sort' => $column, 'dir' => $nextDir]));
};
$sortMark = function (string $column) use ($sort, $dir): string {
    if ($sort !== $column) {
        return '';
    }
    return $dir === 'asc' ? ' ▲' : ' ▼';
};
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
$paginationBase = $base . 'reservations';
$paginationQuery = $listParams;
?>
<div class="card">
    <div class="page-heading">
        <div>
            <h1 style="margin-bottom:4px;">Réservations</h1>
            <p class="muted" style="margin:0;">Recherchez, filtrez et suivez les réservations des voyageurs.</p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="<?= $e($base) ?>reservations/corbeille">Corbeille<?php if (!empty($trashCount)): ?> (<?= $e((string) ((int) $trashCount)) ?>)<?php endif; ?></a>
            <a class="btn btn-primary" href="<?= $e($withReturn($base . 'reservations/nouveau')) ?>">Nouvelle réservation</a>
        </div>
    </div>

    <form method="get" action="<?= $e($base) ?>reservations" class="filters filters-grid" role="search">
        <div class="field" style="margin-bottom:0;">
            <label for="q">Recherche</label>
            <input id="q" name="q" type="search" value="<?= $e($q) ?>" placeholder="Voyageur, téléphone ou note">
        </div>
        <div class="field" style="margin-bottom:0;">
            <label for="statut">Statut</label>
            <select id="statut" name="statut">
                <option value="">Tous</option>
                <?php foreach ($statusLabels as $value => $label): ?>
                    <option value="<?= $e($value) ?>" <?= $statutFilter === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field" style="margin-bottom:0;">
            <label for="date">Date de création</label>
            <input id="date" name="date" type="date" value="<?= $e($dateFilter) ?>">
        </div>
        <input type="hidden" name="sort" value="<?= $e($sort) ?>">
        <input type="hidden" name="dir" value="<?= $e($dir) ?>">
        <div class="actions filters-actions">
            <button class="btn btn-primary" type="submit">Filtrer</button>
            <a class="btn btn-secondary" href="<?= $e($base) ?>reservations">Réinitialiser</a>
        </div>
    </form>

    <?php if (count($items) === 0): ?>
        <div class="empty-state">
            <?php if ($hasFilters): ?>
                <p style="margin-top:0;"><strong>Aucune réservation ne correspond à ces critères.</strong></p>
                <p class="muted">Modifiez votre recherche ou réinitialisez les filtres.</p>
                <a class="btn btn-secondary" href="<?= $e($base) ?>reservations">Réinitialiser les filtres</a>
            <?php else: ?>
                <p style="margin-top:0;"><strong>Aucune réservation pour le moment.</strong></p>
                <p class="muted">Créez une réservation pour enregistrer des places sur un trajet.</p>
                <a class="btn btn-primary" href="<?= $e($base) ?>reservations/nouveau">Créer une réservation</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><a href="<?= $e($sortUrl('id')) ?>">Réservation<?= $e($sortMark('id')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('client')) ?>">Voyageur<?= $e($sortMark('client')) ?></a></th>
                        <th>Téléphone</th>
                        <th><a href="<?= $e($sortUrl('statut')) ?>">Statut<?= $e($sortMark('statut')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('places')) ?>">Places<?= $e($sortMark('places')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('montant')) ?>">Montant<?= $e($sortMark('montant')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('date')) ?>">Créée le<?= $e($sortMark('date')) ?></a></th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $r): ?>
                        <?php
                        $id = (int) ($r['id'] ?? 0);
                        $clientId = (int) ($r['client_id'] ?? 0);
                        $clientName = trim((string) ($r['client_prenom'] ?? '') . ' ' . (string) ($r['client_nom'] ?? ''));
                        $phone = (string) ($r['client_telephone'] ?? '');
                        $statut = (string) ($r['statut'] ?? '');
                        $statutLabel = $statusLabels[$statut] ?? $statut;
                        $statutClass = $statusClasses[$statut] ?? 'badge-muted';
                        $places = (int) ($r['places'] ?? 0);
                        $montant = (int) ($r['montant_total_centimes'] ?? 0);
                        $creeLe = (string) ($r['cree_le'] ?? '');
                        ?>
                        <tr>
                            <td><a href="<?= $e($withReturn($base . 'reservations/' . $id)) ?>"><strong>#<?= $e((string) $id) ?></strong></a></td>
                            <td>
                                <a href="<?= $e($base . 'voyageurs/' . $clientId) ?>"><?= $e($clientName !== '' ? $clientName : 'Voyageur #' . $clientId) ?></a>
                            </td>
                            <td><?= $phone !== '' ? $e($phone) : '<span class="muted">—</span>' ?></td>
                            <td><span class="badge <?= $e($statutClass) ?>"><?= $e($statutLabel) ?></span></td>
                            <td><?= $e((string) $places) ?></td>
                            <td><?= $e($formatMoney($montant)) ?></td>
                            <td><?= $e($formatDate($creeLe)) ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-secondary" href="<?= $e($withReturn($base . 'reservations/' . $id)) ?>">Voir</a>
                                    <?php if ($statut !== 'annulee'): ?>
                                        <a class="btn btn-secondary" href="<?= $e($withReturn($base . 'reservations/' . $id . '/annuler')) ?>">Annuler</a>
                                    <?php endif; ?>
                                    <a class="btn btn-danger" href="<?= $e($withReturn($base . 'reservations/' . $id . '/supprimer')) ?>">Supprimer</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php require __DIR__ . '/../_pagination.php'; ?>
    <?php endif; ?>
</div>
