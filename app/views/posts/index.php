<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$title = "Posts — RideM'lamina";
$base = isset($base_url) ? (string) $base_url : '/';
$items = isset($posts) && is_array($posts) ? $posts : [];
?>
<div class="card">
    <h1>Posts</h1>
    <p class="muted">Loaded via ActiveRecord from SimplePdo (run <code>php runway migrate</code> if empty).</p>
    <?php if (count($items) === 0): ?>
        <p>No posts yet.</p>
    <?php else: ?>
        <ul class="posts">
            <?php foreach ($items as $post): ?>
                <?php if (!$post instanceof \App\Model\Post) { continue; } ?>
                <li>
                    <a href="<?= $e($base . 'posts/' . $post->id) ?>"><strong><?= $e($post->title) ?></strong></a>
                    <div class="muted">#<?= $e((string) $post->id) ?><?php if (!empty($post->created_at)): ?> · <?= $e($post->created_at) ?><?php endif; ?></div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
