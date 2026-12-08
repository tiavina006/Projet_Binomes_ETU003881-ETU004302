<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$items = (isset($trips) && is_array($trips)) ? $trips : [];
$categoryOptions = (isset($categories) && is_array($categories)) ? $categories : [];
$filters = (isset($filters) && is_array($filters)) ? $filters : [];
$sort = isset($sort) ? (string) $sort : 'date_depart';
$dir = isset($dir) ? (string) $dir : 'asc';
$q = isset($filters['q']) ? (string) $filters['q'] : '';
$destinationFilter = isset($filters['destination']) ? (string) $filters['destination'] : '';
$dateFilter = isset($filters['date']) ? (string) $filters['date'] : '';
$categoryFilter = isset($filters['categorie_id']) ? (string) $filters['categorie_id'] : '';
$title = "Trajets — RideM'lamina";

$sortUrl = function (string $column) use ($base, $filters, $sort, $dir): string {
    $nextDir = ($sort === $column && $dir === 'asc') ? 'desc' : 'asc';
    return $base . 'trajets?' . http_build_query(array_merge($filters, ['sort' => $column, 'dir' => $nextDir]));
};
$sortMark = function (string $column) use ($sort, $dir): string {
    if ($sort !== $column) {
        return '';
    }
    return $dir === 'asc' ? ' ▲' : ' ▼';
};
$formatDate = function (string $value): string {
    $ts = strtotime(str_replace('T', ' ', $value));
    return $ts === false ? $value : date('d/m/Y à H:i', $ts);
};
$formatMoney = function (int $cents): string {
    return number_format($cents / 100, 0, ',', ' ') . ' Ar';
};
$paginationBase = $base . 'trajets';
$paginationQuery = array_merge($filters, ['sort' => $sort, 'dir' => $dir]);
?>
<div class="card">
    <div class="page-heading">
        <div>
            <h1 style="margin-bottom:4px;">Trajets</h1>
            <p class="muted" style="margin:0;">Recherchez, filtrez et gérez les départs programmés.</p>
        </div>
        <a class="btn btn-primary" href="<?= $e($base) ?>trajets/nouveau">Nouveau trajet</a>
    </div>

    <form method="get" action="<?= $e($base) ?>trajets" class="filters filters-grid" role="search">
        <div class="field" style="margin-bottom:0;">
            <label for="q">Recherche</label>
            <input id="q" name="q" type="search" value="<?= $e($q) ?>" placeholder="Origine, destination ou axe">
        </div>
        <div class="field" style="margin-bottom:0;">
            <label for="destination">Destination</label>
            <input id="destination" name="destination" type="search" value="<?= $e($destinationFilter) ?>" placeholder="Ex. Mahajanga">
        </div>
        <div class="field" style="margin-bottom:0;">
            <label for="date">Date de départ</label>
            <input id="date" name="date" type="date" value="<?= $e($dateFilter) ?>">
        </div>
        <div class="field" style="margin-bottom:0;">
            <label for="categorie_id">Catégorie</label>
            <select id="categorie_id" name="categorie_id">
                <option value="">Toutes</option>
                <?php foreach ($categoryOptions as $cat): ?>
                    <?php $catId = (string) ($cat['id'] ?? ''); ?>
                    <option value="<?= $e($catId) ?>" <?= $catId === $categoryFilter ? 'selected' : '' ?>><?= $e((string) ($cat['nom'] ?? '')) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <input type="hidden" name="sort" value="<?= $e($sort) ?>">
        <input type="hidden" name="dir" value="<?= $e($dir) ?>">
        <div class="actions filters-actions">
            <button class="btn btn-primary" type="submit">Filtrer</button>
            <a class="btn btn-secondary" href="<?= $e($base) ?>trajets">Réinitialiser</a>
        </div>
    </form>

    <?php if (count($items) === 0): ?>
        <div class="empty-state">
            <p style="margin-top:0;"><strong>Aucun trajet trouvé.</strong></p>
            <p class="muted">Modifiez vos critères ou créez un nouveau départ.</p>
            <a class="btn btn-primary" href="<?= $e($base) ?>trajets/nouveau">Créer un trajet</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><a href="<?= $e($sortUrl('origine')) ?>">Origine<?= $e($sortMark('origine')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('destination')) ?>">Destination<?= $e($sortMark('destination')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('date_depart')) ?>">Départ<?= $e($sortMark('date_depart')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('categorie')) ?>">Catégorie<?= $e($sortMark('categorie')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('prix')) ?>">Prix<?= $e($sortMark('prix')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('places_disponibles')) ?>">Places<?= $e($sortMark('places_disponibles')) ?></a></th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $t): ?>
                        <?php
                        $id = (int) ($t['id'] ?? 0);
                        $origine = (string) ($t['origine'] ?? '');
                        $destination = (string) ($t['destination'] ?? '');
                        $dateDepart = (string) ($t['date_depart'] ?? '');
                        $categorie = (string) ($t['categorie_nom'] ?? '');
                        $prix = (int) ($t['prix_centimes'] ?? 0);
                        $placesTotal = (int) ($t['places_total'] ?? 0);
                        $placesDispo = (int) ($t['places_disponibles'] ?? 0);
                        $isFull = $placesDispo === 0;
                        ?>
                        <tr>
                            <td><?= $e($origine) ?></td>
                            <td><a href="<?= $e($base . 'trajets/' . $id) ?>"><strong><?= $e($destination) ?></strong></a></td>
                            <td><?= $e($formatDate($dateDepart)) ?></td>
                            <td><?= $e($categorie) ?></td>
                            <td><?= $e($formatMoney($prix)) ?></td>
                            <td>
                                <?php if ($isFull): ?>
                                    <span class="badge badge-danger">Complet</span>
                                <?php else: ?>
                                    <span class="badge badge-success"><?= $e((string) $placesDispo) ?> / <?= $e((string) $placesTotal) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-secondary" href="<?= $e($base . 'trajets/' . $id) ?>">Voir</a>
                                    <a class="btn btn-secondary" href="<?= $e($base . 'trajets/' . $id . '/modifier') ?>">Modifier</a>
                                    <a class="btn btn-danger" href="<?= $e($base . 'trajets/' . $id . '/supprimer') ?>">Supprimer</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php include __DIR__ . '/../_pagination.php'; ?>
    <?php endif; ?>
</div>
