<?php
require __DIR__ . '/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$post = getPost($id);

if (!$post) {
    http_response_code(404);
    $pageTitle = 'Не найдено';
    require __DIR__ . '/../includes/header.php';
    echo '<main class="layout"><p class="empty">Запись не найдена</p></main>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$pageTitle = $post['title'];
require __DIR__ . '/../includes/header.php';
?>
<main class="layout">
  <article class="post">
    <h2><?= e($post['title']) ?></h2>
    <time datetime="<?= e($post['created_at']) ?>"><?= e($post['created_at']) ?></time>
    <p><?= nl2br(e($post['content'])) ?></p>
    <p>
      <a href="edit.php?id=<?= (int)$post['id'] ?>">Изменить</a> ·
      <a href="delete.php?id=<?= (int)$post['id'] ?>">Удалить</a> ·
      <a href="index.php">К списку</a>
    </p>
  </article>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>