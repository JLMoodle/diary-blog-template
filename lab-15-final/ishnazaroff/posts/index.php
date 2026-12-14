<?php
require dirname(__DIR__) . '/includes/functions.php';

$pageTitle = 'Все записи';
require dirname(__DIR__) . '/includes/header.php';

$posts = getPosts();
$currentUserId = currentUserId();

$posts = array_values(array_filter($posts, static function (array $post) use ($currentUserId): bool {
    $status = $post['status'] ?? 'published';
    if ($status !== 'draft') {
        return true;
    }
    return $currentUserId !== null
        && isset($post['user_id'])
        && (int) $post['user_id'] === (int) $currentUserId;
}));
?>
<main class="layout">
  <section class="posts">
    <h2>Все записи</h2>

    <p><a class="btn" href="add.php">Новая запись</a></p>

    <?php if (count($posts) === 0): ?>
      <p class="empty">Записей пока нет.</p>
    <?php endif; ?>

    <?php foreach ($posts as $post): ?>
      <?php
        $isOwner = $currentUserId !== null
            && isset($post['user_id'])
            && (int) $post['user_id'] === (int) $currentUserId;
        $categoryLabel = $post['category_name'] ?? $post['category'] ?? null;
      ?>
      <article class="post">
        <h3><?= e($post['title']) ?></h3>
        <time datetime="<?= e($post['created_at']) ?>"><?= e($post['created_at']) ?></time>
        <?php if (!empty($categoryLabel)): ?>
          <span> · Категория: <?= e($categoryLabel) ?></span>
        <?php endif; ?>
        <p><?= e(mb_strimwidth($post['content'], 0, 200, '…')) ?></p>
        <p>
          <a class="read-more" href="view.php?id=<?= (int) $post['id'] ?>">Читать</a>
          <?php if ($isOwner): ?>
            · <a href="edit.php?id=<?= (int) $post['id'] ?>">Изменить</a>
            · <a href="delete.php?id=<?= (int) $post['id'] ?>">Удалить</a>
          <?php endif; ?>
        </p>
      </article>
    <?php endforeach; ?>
  </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
