<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$csrf = isset($csrf_token) ? (string) $csrf_token : '';
$items = (isset($customers) && is_array($customers)) ? $customers : [];
$pagination = (isset($pagination) && is_array($pagination)) ? $pagination : [];
$title = "Corbeille des voyageurs — RideM'lamina";
$formatDate = function (string $value): string {
    if ($value === '') {
        return '—';
    }
    $ts = strtotime(str_replace('T', ' ', $value));
    return $ts === false ? $value : date('d/m/Y à H:i', $ts);
};
$paginationBase = $base . 'voyageurs/corbeille';
$paginationQuery = [];
?>
<div class="card">
    <div class="page-heading">
        <div>
            <p class="muted" style="margin:0 0 6px;"><a href="<?= $e($base) ?>voyageurs">← Retour aux voyageurs</a></p>
            <h1 style="margin-bottom:4px;">Corbeille des voyageurs</h1>
            <p class="muted" style="margin:0;">Les voyageurs supprimés peuvent être restaurés.</p>
        </div>
    </div>

    <?php if (count($items) === 0): ?>
        <div class="empty-state">
            <p style="margin:0;"><strong>La corbeille est vide.</strong></p>
            <p class="muted" style="margin-bottom:0;">Aucun voyageur supprimé.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Téléphone</th>
                        <th>Courriel</th>
                        <th>Réservations actives</th>
                        <th>Supprimé le</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $c): ?>
                        <?php
                        $id = (int) ($c['id'] ?? 0);
                        $nomComplet = trim((string) ($c['prenom'] ?? '') . ' ' . (string) ($c['nom'] ?? ''));
                        $mail = (string) ($c['courriel'] ?? '');
                        ?>
                        <tr>
                            <td><strong><?= $e($nomComplet) ?></strong></td>
                            <td><?= $e((string) ($c['telephone'] ?? '')) ?></td>
                            <td><?= $mail !== '' ? $e($mail) : '<span class="muted">—</span>' ?></td>
                            <td><?= $e((string) ((int) ($c['reservations_actives'] ?? 0))) ?></td>
                            <td><?= $e($formatDate((string) ($c['deleted_at'] ?? ''))) ?></td>
                            <td>
                                <form method="post" action="<?= $e($base . 'voyageurs/' . $id . '/restaurer') ?>">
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
