<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$title = "Voyageurs — RideM'lamina";
$base = isset($base_url) ? (string) $base_url : '/';
$items = (isset($customers) && is_array($customers)) ? $customers : [];
$filters = (isset($filters) && is_array($filters)) ? $filters : [];
$sort = isset($sort) ? (string) $sort : 'nom';
$dir = isset($dir) ? (string) $dir : 'asc';
$q = (string) ($filters['q'] ?? '');
$contactFilter = (string) ($filters['contact'] ?? '');
$adresseFilter = (string) ($filters['adresse'] ?? '');
$pagination = (isset($pagination) && is_array($pagination)) ? $pagination : [];
$returnTo = isset($returnTo) ? (string) $returnTo : '';
$hasFilters = $q !== '' || $contactFilter !== '' || $adresseFilter !== '';

$listParams = array_filter(
    ['q' => $q, 'contact' => $contactFilter, 'adresse' => $adresseFilter, 'sort' => $sort, 'dir' => $dir],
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
    return $base . 'voyageurs?' . http_build_query(array_merge($listParams, ['sort' => $column, 'dir' => $nextDir]));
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
    return $ts === false ? $value : date('d/m/Y', $ts);
};
$paginationBase = $base . 'voyageurs';
$paginationQuery = $listParams;
?>
<div class="card">
    <div class="page-heading">
        <div>
            <h1 style="margin-bottom:4px;">Voyageurs</h1>
            <p class="muted" style="margin:0;">Recherchez, filtrez et gérez les voyageurs enregistrés.</p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="<?= $e($base) ?>voyageurs/corbeille">Corbeille<?php if (!empty($trashCount)): ?> (<?= $e((string) ((int) $trashCount)) ?>)<?php endif; ?></a>
            <a class="btn btn-primary" href="<?= $e($withReturn($base . 'voyageurs/nouveau')) ?>">Nouveau voyageur</a>
        </div>
    </div>

    <form method="get" action="<?= $e($base) ?>voyageurs" class="filters filters-grid" role="search">
        <div class="field" style="margin-bottom:0;">
            <label for="q">Recherche</label>
            <input id="q" name="q" type="search" value="<?= $e($q) ?>" placeholder="Nom, téléphone, e-mail ou adresse">
        </div>
        <div class="field" style="margin-bottom:0;">
            <label for="contact">Courriel</label>
            <select id="contact" name="contact">
                <option value="">Tous</option>
                <option value="avec" <?= $contactFilter === 'avec' ? 'selected' : '' ?>>Renseigné</option>
                <option value="sans" <?= $contactFilter === 'sans' ? 'selected' : '' ?>>Non renseigné</option>
            </select>
        </div>
        <div class="field" style="margin-bottom:0;">
            <label for="adresse">Adresse</label>
            <select id="adresse" name="adresse">
                <option value="">Toutes</option>
                <option value="avec" <?= $adresseFilter === 'avec' ? 'selected' : '' ?>>Renseignée</option>
                <option value="sans" <?= $adresseFilter === 'sans' ? 'selected' : '' ?>>Non renseignée</option>
            </select>
        </div>
        <input type="hidden" name="sort" value="<?= $e($sort) ?>">
        <input type="hidden" name="dir" value="<?= $e($dir) ?>">
        <div class="actions filters-actions">
            <button class="btn btn-primary" type="submit">Filtrer</button>
            <a class="btn btn-secondary" href="<?= $e($base) ?>voyageurs">Réinitialiser</a>
        </div>
    </form>

    <?php if (count($items) === 0): ?>
        <div class="empty-state">
            <?php if ($hasFilters): ?>
                <p style="margin-top:0;"><strong>Aucun voyageur ne correspond à ces critères.</strong></p>
                <p class="muted">Modifiez votre recherche ou réinitialisez les filtres.</p>
                <a class="btn btn-secondary" href="<?= $e($base) ?>voyageurs">Réinitialiser les filtres</a>
            <?php else: ?>
                <p style="margin-top:0;"><strong>Aucun voyageur pour le moment.</strong></p>
                <p class="muted">Créez un premier voyageur pour commencer à enregistrer des réservations.</p>
                <a class="btn btn-primary" href="<?= $e($base) ?>voyageurs/nouveau">Créer un voyageur</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><a href="<?= $e($sortUrl('nom')) ?>">Nom<?= $e($sortMark('nom')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('telephone')) ?>">Téléphone<?= $e($sortMark('telephone')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('courriel')) ?>">Courriel<?= $e($sortMark('courriel')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('adresse')) ?>">Adresse<?= $e($sortMark('adresse')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('cree_le')) ?>">Créé le<?= $e($sortMark('cree_le')) ?></a></th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $c): ?>
                        <?php
                            $id = (int) ($c['id'] ?? 0);
                            $nomComplet = trim((string) ($c['prenom'] ?? '') . ' ' . (string) ($c['nom'] ?? ''));
                            $tel = (string) ($c['telephone'] ?? '');
                            $mail = (string) ($c['courriel'] ?? '');
                            $adresse = (string) ($c['adresse'] ?? '');
                            $creeLe = (string) ($c['cree_le'] ?? '');
                        ?>
                        <tr>
                            <td><a href="<?= $e($withReturn($base . 'voyageurs/' . $id)) ?>"><strong><?= $e($nomComplet) ?></strong></a></td>
                            <td><?= $e($tel) ?></td>
                            <td><?= $mail !== '' ? $e($mail) : '<span class="muted">—</span>' ?></td>
                            <td><?= $adresse !== '' ? $e($adresse) : '<span class="muted">—</span>' ?></td>
                            <td><?= $e($formatDate($creeLe)) ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-secondary" href="<?= $e($withReturn($base . 'voyageurs/' . $id)) ?>">Voir</a>
                                    <a class="btn btn-secondary" href="<?= $e($withReturn($base . 'voyageurs/' . $id . '/modifier')) ?>">Modifier</a>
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
