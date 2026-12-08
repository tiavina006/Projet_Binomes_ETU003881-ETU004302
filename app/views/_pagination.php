<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$p = (isset($pagination) && is_array($pagination)) ? $pagination : [];
$page = (int) ($p['page'] ?? 1);
$totalPages = (int) ($p['totalPages'] ?? 1);
$total = (int) ($p['total'] ?? 0);
$from = (int) ($p['from'] ?? 0);
$to = (int) ($p['to'] ?? 0);
$paginationBase = isset($paginationBase) ? (string) $paginationBase : '';
$paginationQuery = (isset($paginationQuery) && is_array($paginationQuery)) ? $paginationQuery : [];
$pageUrl = function (int $target) use ($paginationBase, $paginationQuery): string {
    $params = $paginationQuery;
    $params['page'] = $target;
    return $paginationBase . '?' . http_build_query($params);
};
?>
<div class="pagination-bar">
    <p class="muted pagination-summary">
        <?php if ($total === 0): ?>
            Aucun résultat.
        <?php else: ?>
            Résultats <?= $e((string) $from) ?> à <?= $e((string) $to) ?> sur <?= $e((string) $total) ?>.
        <?php endif; ?>
    </p>
    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($page > 1): ?>
                <a class="btn btn-secondary btn-small" href="<?= $e($pageUrl($page - 1)) ?>" rel="prev">← Précédent</a>
            <?php endif; ?>

            <?php
            $start = max(1, $page - 2);
            $end = min($totalPages, $page + 2);
            if ($start > 1) {
                echo '<a class="btn btn-secondary btn-small" href="' . $e($pageUrl(1)) . '">1</a>';
                if ($start > 2) {
                    echo '<span class="muted pagination-gap">…</span>';
                }
            }
            for ($i = $start; $i <= $end; $i++) {
                $isCurrent = $i === $page;
                echo '<a class="btn btn-small ' . ($isCurrent ? 'btn-primary' : 'btn-secondary') . '"'
                    . ' href="' . $e($pageUrl($i)) . '"'
                    . ($isCurrent ? ' aria-current="page"' : '') . '>'
                    . $e((string) $i) . '</a>';
            }
            if ($end < $totalPages) {
                if ($end < $totalPages - 1) {
                    echo '<span class="muted pagination-gap">…</span>';
                }
                echo '<a class="btn btn-secondary btn-small" href="' . $e($pageUrl($totalPages)) . '">' . $e((string) $totalPages) . '</a>';
            }
            ?>

            <?php if ($page < $totalPages): ?>
                <a class="btn btn-secondary btn-small" href="<?= $e($pageUrl($page + 1)) ?>" rel="next">Suivant →</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
