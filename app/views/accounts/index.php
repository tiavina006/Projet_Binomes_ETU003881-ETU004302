<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$items = (isset($users) && is_array($users)) ? $users : [];
$roleOptions = (isset($roles) && is_array($roles)) ? $roles : [];
$filters = (isset($filters) && is_array($filters)) ? $filters : [];
$sort = isset($sort) ? (string) $sort : 'nom';
$dir = isset($dir) ? (string) $dir : 'asc';
$q = isset($filters['q']) ? (string) $filters['q'] : '';
$roleFilter = isset($filters['role']) ? (string) $filters['role'] : '';
$actifFilter = isset($filters['actif']) ? (string) $filters['actif'] : '';
$currentUserId = isset($currentUserId) ? (int) $currentUserId : 0;
$csrf = isset($csrf_token) ? (string) $csrf_token : '';
$title = "Comptes — RideM'lamina";

$roleLabels = [
    'guichetier' => 'Guichetier',
    'gestionnaire' => 'Gestionnaire',
    'administrateur' => 'Administrateur',
];
$sortUrl = function (string $column) use ($base, $filters, $sort, $dir): string {
    $nextDir = ($sort === $column && $dir === 'asc') ? 'desc' : 'asc';
    return $base . 'comptes?' . http_build_query(array_merge($filters, ['sort' => $column, 'dir' => $nextDir]));
};
$sortMark = function (string $column) use ($sort, $dir): string {
    if ($sort !== $column) {
        return '';
    }
    return $dir === 'asc' ? ' ▲' : ' ▼';
};
$paginationBase = $base . 'comptes';
$paginationQuery = array_merge($filters, ['sort' => $sort, 'dir' => $dir]);
?>
<div class="card">
    <div class="page-heading">
        <div>
            <h1 style="margin-bottom:4px;">Comptes utilisateurs</h1>
            <p class="muted" style="margin:0;">Modifiez les rôles et activez ou désactivez les comptes.</p>
        </div>
    </div>

    <form method="get" action="<?= $e($base) ?>comptes" class="filters" role="search">
        <div class="field">
            <label for="q">Rechercher</label>
            <input id="q" name="q" type="search" value="<?= $e($q) ?>" placeholder="Nom ou e-mail">
        </div>
        <div class="field">
            <label for="role">Rôle</label>
            <select id="role" name="role">
                <option value="">Tous</option>
                <?php foreach ($roleOptions as $option): ?>
                    <option value="<?= $e($option) ?>" <?= $option === $roleFilter ? 'selected' : '' ?>><?= $e($roleLabels[$option] ?? $option) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="actif">Statut</label>
            <select id="actif" name="actif">
                <option value="">Tous</option>
                <option value="1" <?= $actifFilter === '1' ? 'selected' : '' ?>>Actifs</option>
                <option value="0" <?= $actifFilter === '0' ? 'selected' : '' ?>>Désactivés</option>
            </select>
        </div>
        <input type="hidden" name="sort" value="<?= $e($sort) ?>">
        <input type="hidden" name="dir" value="<?= $e($dir) ?>">
        <div class="actions filters-actions">
            <button class="btn btn-primary" type="submit">Filtrer</button>
            <a class="btn btn-secondary" href="<?= $e($base) ?>comptes">Réinitialiser</a>
        </div>
    </form>

    <?php if (count($items) === 0): ?>
        <div class="empty-state">
            <p style="margin:0;"><strong>Aucun compte trouvé.</strong></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><a href="<?= $e($sortUrl('nom')) ?>">Nom<?= $e($sortMark('nom')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('email')) ?>">E-mail<?= $e($sortMark('email')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('role')) ?>">Rôle<?= $e($sortMark('role')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('actif')) ?>">Statut<?= $e($sortMark('actif')) ?></a></th>
                        <th><a href="<?= $e($sortUrl('cree_le')) ?>">Créé le<?= $e($sortMark('cree_le')) ?></a></th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <?php
                        $id = (int) ($item['id'] ?? 0);
                        $nom = (string) ($item['nom'] ?? '');
                        $email = (string) ($item['email'] ?? '');
                        $role = (string) ($item['role'] ?? '');
                        $isActive = (int) ($item['actif'] ?? 0) === 1;
                        $createdAt = (string) ($item['cree_le'] ?? '');
                        $isSelf = $id === $currentUserId;
                        $roleToken = (string) ($item['roleFormToken'] ?? '');
                        $statusToken = (string) ($item['statusFormToken'] ?? '');
                        ?>
                        <tr>
                            <td>
                                <strong><?= $e($nom) ?></strong>
                                <?php if ($isSelf): ?><span class="muted">(vous)</span><?php endif; ?>
                            </td>
                            <td><?= $e($email) ?></td>
                            <td><?= $e($roleLabels[$role] ?? $role) ?></td>
                            <td>
                                <?php if ($isActive): ?>
                                    <span class="badge badge-success">Actif</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Désactivé</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $createdAt !== '' ? $e($createdAt) : '<span class="muted">—</span>' ?></td>
                            <td>
                                <?php if ($isSelf): ?>
                                    <span class="muted">Gérez votre compte depuis « Mon profil ».</span>
                                <?php else: ?>
                                    <div class="actions">
                                        <form method="post" action="<?= $e($base . 'comptes/' . $id . '/role') ?>" class="actions" style="margin:0;">
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
                                            <input type="hidden" name="form_token" value="<?= $e($roleToken) ?>">
                                            <select name="role" aria-label="Rôle de <?= $e($nom) ?>" style="padding:0.35rem 0.5rem;border:1px solid var(--border);border-radius:8px;font:inherit;">
                                                <?php foreach ($roleOptions as $option): ?>
                                                    <option value="<?= $e($option) ?>" <?= $option === $role ? 'selected' : '' ?>><?= $e($roleLabels[$option] ?? $option) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="btn btn-secondary btn-small" type="submit">Changer le rôle</button>
                                        </form>

                                        <form method="post" action="<?= $e($base . 'comptes/' . $id . '/statut') ?>" style="margin:0;">
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
                                            <input type="hidden" name="form_token" value="<?= $e($statusToken) ?>">
                                            <button class="btn <?= $isActive ? 'btn-danger' : 'btn-primary' ?> btn-small" type="submit">
                                                <?= $isActive ? 'Désactiver' : 'Réactiver' ?>
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php include __DIR__ . '/../_pagination.php'; ?>
    <?php endif; ?>
</div>
