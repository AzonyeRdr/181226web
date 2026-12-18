<?php

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$title = 'Posts — FlightPHP Skeleton';
ob_start();
?>
<div class="card">
    <h1>Posts</h1>
    <p class="muted">Loaded via ActiveRecord from SimplePdo (run <code>php runway migrate</code> if empty).</p>
    <?php if (empty($posts)): ?>
        <p>No posts yet.</p>
    <?php else: ?>
        <ul class="posts">
            <?php foreach ($posts as $post): ?>
                <li>
                    <a href="<?= $escape($base_url ?? '/') ?>posts/<?= $escape($post->id) ?>"><strong><?= $escape($post->title) ?></strong></a>
                    <div class="muted">#<?= $escape($post->id) ?><?php if (!empty($post->created_at)): ?> · <?= $escape($post->created_at) ?><?php endif; ?></div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';