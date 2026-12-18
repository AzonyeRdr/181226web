<?php

/** @var \App\Model\Post $post */
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$title = (string) $post->title . ' — FlightPHP Skeleton';
ob_start();
?>
<div class="card">
    <p class="muted"><a href="<?= $escape($base_url ?? '/') ?>posts">&larr; All posts</a></p>
    <h1><?= $escape($post->title) ?></h1>
    <p><?= $escape($post->content) ?></p>
    <?php if (!empty($post->created_at)): ?>
        <p class="muted">Created <?= $escape($post->created_at) ?></p>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';