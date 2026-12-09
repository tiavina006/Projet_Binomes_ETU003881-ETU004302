<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$nonce = isset($csp_nonce) ? (string) $csp_nonce : '';
$today = isset($today) ? (string) $today : date('Y-m-d');
$todayLabel = isset($todayLabel) ? (string) $todayLabel : $today;
$computedAt = isset($computedAt) ? (string) $computedAt : '';
$reservationsToday = isset($reservationsToday) ? (int) $reservationsToday : 0;
$revenueCents = isset($revenueCents) ? (int) $revenueCents : 0;
$totalSeats = isset($totalSeats) ? (int) $totalSeats : 0;
$availableSeats = isset($availableSeats) ? (int) $availableSeats : 0;
$filledSeats = isset($filledSeats) ? (int) $filledSeats : 0;
$fillRate = isset($fillRate) ? (float) $fillRate : 0.0;
$chartLabels = (isset($chartLabels) && is_array($chartLabels)) ? array_values($chartLabels) : [];
$chartValues = (isset($chartValues) && is_array($chartValues)) ? array_values($chartValues) : [];
$title = "Tableau de bord — RideM'lamina";

$todayUrl = $base . 'reservations?' . http_build_query(['date' => $today]);
$paidUrl = $base . 'reservations?' . http_build_query(['statut' => 'payee']);
$tripsUrl = $base . 'trajets';
$listUrl = $base . 'reservations';

$formatMoney = function (int $cents): string {
    return number_format($cents / 100, 0, ',', ' ') . ' Ar';
};
$formatNumber = function (int $value): string {
    return number_format($value, 0, ',', ' ');
};
$chartJson = json_encode(
    ['labels' => $chartLabels, 'values' => $chartValues],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
) ?: '{"labels":[],"values":[]}';
?>
<div class="card">
    <div class="page-heading">
        <div>
            <h1 style="margin-bottom:4px;">Tableau de bord</h1>
            <p class="muted" style="margin:0;">
                Synthèse des réservations et des trajets, calculée le
                <strong><?= $e($computedAt) ?></strong>.
            </p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="<?= $e($listUrl) ?>">Réservations</a>
            <a class="btn btn-secondary" href="<?= $e($tripsUrl) ?>">Trajets</a>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat">
            <div class="stat-label">Réservations du jour</div>
            <div class="stat-value"><?= $e($formatNumber($reservationsToday)) ?></div>
            <div class="muted" style="font-size:0.9rem;">
                <?= $e($todayLabel) ?> ·
                <a href="<?= $e($todayUrl) ?>">voir dans la liste</a>
            </div>
        </div>

        <div class="stat">
            <div class="stat-label">Taux de remplissage</div>
            <div class="stat-value"><?= $e(number_format($fillRate, 1, ',', ' ')) ?> %</div>
            <div class="muted" style="font-size:0.9rem;">
                <?= $e($formatNumber($filledSeats)) ?> / <?= $e($formatNumber($totalSeats)) ?> places occupées ·
                <a href="<?= $e($tripsUrl) ?>">voir les trajets</a>
            </div>
        </div>

        <div class="stat">
            <div class="stat-label">Recettes encaissées</div>
            <div class="stat-value"><?= $e($formatMoney($revenueCents)) ?></div>
            <div class="muted" style="font-size:0.9rem;">
                Réservations payées ·
                <a href="<?= $e($paidUrl) ?>">voir dans la liste</a>
            </div>
        </div>
    </div>

    <p class="muted" style="font-size:0.9rem; margin-bottom:0;">
        Taux de remplissage calculé sur l'ensemble des trajets :
        <?= $e($formatNumber($availableSeats)) ?> place(s) encore disponible(s)
        sur <?= $e($formatNumber($totalSeats)) ?>.
        Les recettes correspondent à la somme des montants des réservations au statut « Payée ».
    </p>
</div>

<div class="card">
    <h2>Réservations des 7 derniers jours</h2>
    <p class="muted" style="margin-top:0;">
        Nombre de réservations créées chaque jour, aujourd'hui inclus.
    </p>

    <div style="position:relative; height:320px;">
        <canvas id="reservations-chart" role="img"
                aria-label="Graphique du nombre de réservations créées sur les sept derniers jours"></canvas>
    </div>

    <details style="margin-top:var(--space-3);">
        <summary>Données du graphique</summary>
        <div class="table-wrap" style="margin-top:var(--space-2);">
            <table>
                <thead>
                    <tr>
                        <th>Jour</th>
                        <th>Réservations</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($chartLabels as $index => $label): ?>
                        <tr>
                            <td><?= $e($label) ?></td>
                            <td><?= $e($formatNumber((int) ($chartValues[$index] ?? 0))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </details>
</div>

<script nonce="<?= $e($nonce) ?>" src="<?= $e($base) ?>assets/vendor/chart.umd.min.js"></script>
<script nonce="<?= $e($nonce) ?>">
(function () {
    var canvas = document.getElementById('reservations-chart');
    if (!canvas || typeof Chart === 'undefined') {
        return;
    }

    var chartData = <?= $chartJson ?>;

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: chartData.labels,
            datasets: [{
                label: 'Réservations',
                data: chartData.values,
                backgroundColor: 'rgba(31, 111, 92, 0.55)',
                borderColor: '#1f6f5c',
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function (context) {
                            return context.parsed.y + ' réservation(s)';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 }
                }
            }
        }
    });
})();
</script>
