<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$title = "Voyageurs — RideM'lamina";
$base = isset($base_url) ? (string) $base_url : '/';
$items = (isset($customers) && is_array($customers)) ? $customers : [];
?>
<div class="card">
    <div style="display:flex; justify-content:space-between; gap:16px; align-items:center; flex-wrap:wrap; margin-bottom:16px;">
        <div>
            <h1 style="margin-bottom:4px;">Voyageurs</h1>
            <p class="muted" style="margin:0;">Gérez les voyageurs enregistrés.</p>
        </div>
        <a class="btn btn-primary" href="<?= $e($base) ?>voyageurs/nouveau">Nouveau voyageur</a>
    </div>

    <?php if (count($items) === 0): ?>
        <div class="empty-state">
            <p style="margin-top:0;"><strong>Aucun voyageur pour le moment.</strong></p>
            <p class="muted">Créez un premier voyageur pour commencer à enregistrer des réservations.</p>
            <a class="btn btn-primary" href="<?= $e($base) ?>voyageurs/nouveau">Créer un voyageur</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Téléphone</th>
                        <th>Courriel</th>
                        <th>Adresse</th>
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
                        ?>
                        <tr>
                            <td><a href="<?= $e($base . 'voyageurs/' . $id) ?>"><strong><?= $e($nomComplet) ?></strong></a></td>
                            <td><?= $e($tel) ?></td>
                            <td><?= $mail !== '' ? $e($mail) : '<span class="muted">—</span>' ?></td>
                            <td><?= $adresse !== '' ? $e($adresse) : '<span class="muted">—</span>' ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-secondary" href="<?= $e($base . 'voyageurs/' . $id) ?>">Voir</a>
                                    <a class="btn btn-secondary" href="<?= $e($base . 'voyageurs/' . $id . '/modifier') ?>">Modifier</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
