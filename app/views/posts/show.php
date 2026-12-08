<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$p = (isset($post) && $post instanceof \App\Model\Post) ? $post : null;
$ptitle = $p !== null ? (string) $p->title : '';
$pcontent = $p !== null ? (string) $p->content : '';
$pcreated = $p !== null ? (string) ($p->created_at ?? '') : '';
$title = $ptitle . " — RideM'lamina";
?>
<div class="card">
    <p class="muted"><a href="<?= $e($base) ?>posts">← All posts</a></p>
    <h1><?= $e($ptitle) ?></h1>
    <p><?= $e($pcontent) ?></p>
    <?php if ($pcreated !== ''): ?>
        <p class="muted">Created <?= $e($pcreated) ?></p>
    <?php endif; ?>
</div>
