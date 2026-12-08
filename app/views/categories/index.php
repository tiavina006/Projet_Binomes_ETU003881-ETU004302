<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$items = (isset($categories) && is_array($categories)) ? $categories : [];
$filters = (isset($filters) && is_array($filters)) ? $filters : [];
$sort = isset($sort) ? (string) $sort : 'nom';
$dir = isset($dir) ? (string) $dir : 'asc';
$search = isset($filters['q']) ? (string) $filters['q'] : '';
$title = "Catégories — RideM'lamina";

$sortUrl = function (string $column) use ($base, $filters, $sort, $dir): string {
    $nextDir = ($sort === $column && $dir === 'asc') ? 'desc' : 'asc';
    return $base . 'categories?' . http_build_query(array_merge($filters, ['sort' => $column, 'dir' => $nextDir]));
};
$sortMark = function (string $column) use ($sort, $dir): string {
    if ($sort !== $column) {
        return '';
    }
    return $dir === 'asc' ? ' ▲' : ' ▼';
};
$paginationBase = $base . 'categories';
$paginationQuery = array_merge($filters, ['sort' => $sort, 'dir' => $dir]);
?>
<div class="card">
    <div class="page-heading">
        <div>
            <h1 style="margin-bottom:4px;">Catégories</h1>
            <p class="muted" style="margin:0;">Gérez les axes routiers (RN1, RN2, RN4, RN6, RN7, etc.).</p>
        </div>
        <a class="btn btn-primary" href="<?= $e($base) ?>categories/nouveau">Nouvelle catégorie</a>
    </div>

    <form method="get" action="<?= $e($base) ?>categories" class="filters" role="search">
        <div class="field" style="margin-bottom:0;">
            <label for="q">Rechercher</label>
            <input id="q" name="q" type="search" value="<?= $e($search) ?>" placeholder="Nom ou description">
        </div>
        <input type="hidden" name="sort" value="<?= $e($sort) ?>">
        <input type="hidden" name="dir" value="<?= $e($dir) ?>">
        <div class="actions">
            <button class="btn btn-primary" type="submit">Rechercher</button>
            <a class="btn btn-secondary" href="<?= $e($base) ?>categories">Réinitialiser</a>
        </div>
    </form>

    <?php if (count($items) === 0): ?>
        <div class="empty-state">
            <p style="margin-top:0;"><strong>Aucune catégorie trouvée.</strong></p>
            <?php if ($search !== ''): ?>
                <p class="muted">Essayez un autre terme de recherche.</p>
            <?php else: ?>
                <p class="muted">Créez une première catégorie pour classer les trajets par axe.</p>
            <?php endif; ?>
            <a class="btn btn-primary" href="<?= $e($base) ?>categories/nouveau">Créer une catégorie</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><a href="<?= $e($sortUrl('nom')) ?>">Nom<?= $e($sortMark('nom')) ?></a></th>
                        <th>Description</th>
                        <th><a href="<?= $e($sortUrl('nb_trajets')) ?>">Trajets<?= $e($sortMark('nb_trajets')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('cree_le')) ?>">Créée le<?= $e($sortMark('cree_le')) ?></a></th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $c): ?>
                        <?php
                        $id = (int) ($c['id'] ?? 0);
                        $nom = (string) ($c['nom'] ?? '');
                        $description = (string) ($c['description'] ?? '');
                        $tripCount = (int) ($c['nb_trajets'] ?? 0);
                        $created = (string) ($c['cree_le'] ?? '');
                        ?>
                        <tr>
                            <td><strong><?= $e($nom) ?></strong></td>
                            <td><?= $description !== '' ? $e($description) : '<span class="muted">—</span>' ?></td>
                            <td>
                                <a href="<?= $e($base . 'trajets?' . http_build_query(['categorie_id' => $id])) ?>">
                                    <?= $e((string) $tripCount) ?>
                                </a>
                            </td>
                            <td><?= $created !== '' ? $e($created) : '<span class="muted">—</span>' ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-secondary" href="<?= $e($base . 'categories/' . $id . '/modifier') ?>">Modifier</a>
                                    <a class="btn btn-danger" href="<?= $e($base . 'categories/' . $id . '/supprimer') ?>">Supprimer</a>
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
