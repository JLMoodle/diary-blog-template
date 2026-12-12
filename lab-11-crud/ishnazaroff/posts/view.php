<?php
require_once dirname(__DIR__) . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$post = getPostById($id);

if (!$post) {
    http_response_code(404);
    $pageTitle = '404 — Запись не найдена';
    require_once dirname(__DIR__) . '/includes/header.php';
    echo '<main class="layout"><h2>404</h2><p>Запись не найдена</p><p><a href="index.php">К списку записей</a></p></main>';
    require_once dirname(__DIR__) . '/includes/footer.php';
    exit;
}

$pageTitle = (string)($post['title'] ?? 'Запись');
require_once dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <article class="post">
    <h2><?= e($post['title'] ?? '') ?></h2>
    <time datetime="<?= e($post['created_at'] ?? '') ?>"><?= e($post['created_at'] ?? '') ?></time>
    <p><?= nl2br(e($post['content'] ?? '')) ?></p>
    <p>
      <a href="index.php">К списку</a>
      <a href="edit.php?id=<?= (int)$post['id'] ?>">Изменить</a>
      <a href="delete.php?id=<?= (int)$post['id'] ?>">Удалить</a>
    </p>
  </article>
</main>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
