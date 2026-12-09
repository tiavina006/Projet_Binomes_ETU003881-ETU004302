<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$c = (isset($customer) && is_array($customer)) ? $customer : [];
$resas = (isset($reservations) && is_array($reservations)) ? $reservations : [];
$id = (int) ($c['id'] ?? 0);
$nomComplet = trim((string) ($c['prenom'] ?? '') . ' ' . (string) ($c['nom'] ?? ''));
$title = $nomComplet !== '' ? ($nomComplet . " — Voyageur") : "Voyageur";
$returnTo = isset($returnTo) ? (string) $returnTo : '';
$listUrl = $base . 'voyageurs' . ($returnTo !== '' ? '?' . $returnTo : '');
$returnParam = $returnTo !== '' ? '?' . http_build_query(['return_to' => $returnTo]) : '';

$statusLabels = [
    'en_attente' => 'En attente',
    'confirmee' => 'Confirmée',
    'annulee' => 'Annulée',
    'payee' => 'Payée',
];
?>
<div class="card">
    <p class="muted"><a href="<?= $e($listUrl) ?>">← Retour à la liste</a></p>
    <div style="display:flex; justify-content:space-between; gap:16px; align-items:flex-start; flex-wrap:wrap;">
        <div>
            <h1 style="margin-bottom:4px;"><?= $e($nomComplet) ?></h1>
            <p class="muted" style="margin:0;">Fiche voyageur #<?= $e((string) $id) ?></p>
        </div>
        <div class="actions">
            <a class="btn btn-primary" href="<?= $e($base . 'reservations/nouveau?' . http_build_query(['client_id' => $id])) ?>">Nouvelle réservation</a>
            <a class="btn btn-secondary" href="<?= $e($base . 'voyageurs/' . $id . '/modifier' . $returnParam) ?>">Modifier</a>
            <a class="btn btn-danger" href="<?= $e($base . 'voyageurs/' . $id . '/supprimer' . $returnParam) ?>">Supprimer</a>
        </div>
    </div>

    <div style="margin-top:20px; display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:16px;">
        <div>
            <div class="muted" style="font-size:0.9rem;">Téléphone</div>
            <div><strong><?= $e((string) ($c['telephone'] ?? '')) ?></strong></div>
        </div>
        <div>
            <div class="muted" style="font-size:0.9rem;">Courriel</div>
            <div><?= !empty($c['courriel']) ? $e((string) $c['courriel']) : '<span class="muted">—</span>' ?></div>
        </div>
        <div>
            <div class="muted" style="font-size:0.9rem;">Adresse</div>
            <div><?= !empty($c['adresse']) ? $e((string) $c['adresse']) : '<span class="muted">—</span>' ?></div>
        </div>
        <div>
            <div class="muted" style="font-size:0.9rem;">Créé le</div>
            <div><?= !empty($c['cree_le']) ? $e((string) $c['cree_le']) : '<span class="muted">—</span>' ?></div>
        </div>
    </div>
</div>

<div class="card">
    <h2>Réservations</h2>
    <?php if (count($resas) === 0): ?>
        <div class="empty-state">
            <p style="margin:0;"><strong>Aucune réservation pour ce voyageur.</strong></p>
            <p class="muted" style="margin-bottom:0;">Les réservations liées à ce voyageur apparaîtront ici.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Statut</th>
                        <th>Montant</th>
                        <th>Lignes</th>
                        <th>Date</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resas as $r): ?>
                        <?php
                            $rid = (int) ($r['id'] ?? 0);
                            $statut = (string) ($r['statut'] ?? '');
                            $statutLabel = $statusLabels[$statut] ?? $statut;
                            $montant = (int) ($r['montant_total_centimes'] ?? 0);
                            $montantFmt = number_format($montant / 100, 2, ',', ' ') . ' Ar';
                            $nbLignes = (int) ($r['nb_lignes'] ?? 0);
                            $date = (string) ($r['cree_le'] ?? '');
                            $notes = (string) ($r['notes'] ?? '');
                        ?>
                        <tr>
                            <td><a href="<?= $e($base . 'reservations/' . $rid) ?>">#<?= $e((string) $rid) ?></a></td>
                            <td><?= $e($statutLabel) ?></td>
                            <td><?= $e($montantFmt) ?></td>
                            <td><?= $e((string) $nbLignes) ?></td>
                            <td><?= $e($date) ?></td>
                            <td><?= $notes !== '' ? $e($notes) : '<span class="muted">—</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
