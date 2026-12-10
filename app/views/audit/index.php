<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$logs = (isset($logs) && is_array($logs)) ? $logs : [];
$actions = (isset($actions) && is_array($actions)) ? $actions : [];
$filters = (isset($filters) && is_array($filters)) ? $filters : [];
$q = (string) ($filters['q'] ?? '');
$selectedAction = (string) ($filters['action'] ?? '');
$pagination = isset($pagination) && is_array($pagination) ? $pagination : [];

$formatDetails = function ($details): string {
    if (!is_array($details) || $details === []) {
        return '—';
    }

    $parts = [];
    foreach ($details as $key => $value) {
        if (is_scalar($value) || $value === null) {
            $display = $value === null ? '—' : (string) $value;
            $parts[] = (string) $key . ' : ' . $display;
        }
    }

    return $parts === [] ? '—' : implode(' · ', $parts);
};
?>
<div class="card">
    <div class="page-heading">
        <div>
            <h1>Journal des actions</h1>
            <p class="muted">Traçabilité des connexions, changements de rôle, suppressions et opérations sensibles.</p>
        </div>
    </div>

    <form class="filters" method="get" action="<?= $e($base) ?>journal">
        <div class="field">
            <label for="q">Recherche</label>
            <input id="q" name="q" type="search" value="<?= $e($q) ?>" placeholder="utilisateur, action, détail…">
        </div>
        <div class="field">
            <label for="action">Action</label>
            <select id="action" name="action">
                <option value="">Toutes</option>
                <?php foreach ($actions as $action): ?>
                    <option value="<?= $e($action) ?>" <?= $action === $selectedAction ? 'selected' : '' ?>><?= $e($action) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="actions filters-actions">
            <button class="btn btn-primary" type="submit">Filtrer</button>
            <a class="btn btn-secondary" href="<?= $e($base) ?>journal">Réinitialiser</a>
        </div>
    </form>

    <?php if ($logs === []): ?>
        <div class="empty-state">Aucune action enregistrée pour ces critères.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Utilisateur</th>
                        <th scope="col">Action</th>
                        <th scope="col">Entité</th>
                        <th scope="col">Détails</th>
                        <th scope="col">IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <?php
                        $userName = (string) ($log['utilisateur_nom'] ?? '');
                        $role = (string) ($log['utilisateur_role'] ?? '');
                        $entity = (string) ($log['entite'] ?? '');
                        $entityId = $log['entite_id'] ?? null;
                        ?>
                        <tr>
                            <td><?= $e((string) ($log['cree_le'] ?? '—')) ?></td>
                            <td>
                                <?php if ($userName !== ''): ?>
                                    <?= $e($userName) ?>
                                    <?php if ($role !== ''): ?><div class="muted"><?= $e($role) ?></div><?php endif; ?>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><code><?= $e((string) ($log['action'] ?? '')) ?></code></td>
                            <td>
                                <?php if ($entity !== ''): ?>
                                    <?= $e($entity) ?><?= $entityId !== null ? ' #' . $e((string) $entityId) : '' ?>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $e($formatDetails($log['detailsDecoded'] ?? null)) ?></td>
                            <td><?= $e((string) ($log['ip'] ?? '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php require __DIR__ . '/../_pagination.php'; ?>
    <?php endif; ?>
</div>
