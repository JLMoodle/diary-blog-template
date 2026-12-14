<?php
require dirname(__DIR__) . '/includes/functions.php';

$id   = (int) ($_GET['id'] ?? 0);
$post = getPost($id);

if ($post === null) {
    http_response_code(404);
    $pageTitle = 'Не найдено';
    require dirname(__DIR__) . '/includes/header.php';
    echo '<main class="layout"><section><h2>Запись не найдена</h2>';
    echo '<p><a href="index.php">К списку записей</a></p></section></main>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}

$currentUserId = currentUserId();
$isOwner = $currentUserId !== null
    && isset($post['user_id'])
    && (int) $post['user_id'] === (int) $currentUserId;

$status = $post['status'] ?? 'published';
if ($status === 'draft' && !$isOwner) {
    http_response_code(403);
    $pageTitle = 'Доступ запрещён';
    require dirname(__DIR__) . '/includes/header.php';
    echo '<main class="layout"><section><h2>Доступ запрещён</h2>';
    echo '<p>Этот черновик доступен только автору.</p>';
    echo '<p><a href="index.php">К списку записей</a></p></section></main>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}

$categoryLabel = $post['category_name'] ?? $post['category'] ?? null;

$pageTitle = $post['title'];
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <section>
    <article class="post">
      <h2><?= e($post['title']) ?></h2>
      <time datetime="<?= e($post['created_at']) ?>"><?= e($post['created_at']) ?></time>
      <?php if (!empty($categoryLabel)): ?>
        <span> · Категория: <?= e($categoryLabel) ?></span>
      <?php endif; ?>
      <p><?= nl2br(e($post['content'])) ?></p>
      <p>
        <?php if ($isOwner): ?>
          <a href="edit.php?id=<?= (int) $post['id'] ?>">Изменить</a>
          · <a href="delete.php?id=<?= (int) $post['id'] ?>">Удалить</a>
          ·
        <?php endif; ?>
        <a href="index.php">К списку</a>
      </p>
    </article>
  </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
