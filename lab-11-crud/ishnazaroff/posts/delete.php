<?php
require_once dirname(__DIR__) . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postId = (int)($_POST['id'] ?? 0);
    if ($postId > 0) {
        deletePost($postId);
    }
    header('Location: index.php');
    exit;
}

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

$pageTitle = 'Удалить запись';
require_once dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <h2>Удаление записи</h2>
  <p>Точно удалить?</p>
  <article class="post">
    <h3><?= e($post['title'] ?? '') ?></h3>
    <time datetime="<?= e($post['created_at'] ?? '') ?>"><?= e($post['created_at'] ?? '') ?></time>
    <p><?= e($post['content'] ?? '') ?></p>
  </article>
  <form method="post" action="delete.php">
    <input type="hidden" name="id" value="<?= (int)$post['id'] ?>">
    <button type="submit">Да, удалить</button>
    <a href="view.php?id=<?= (int)$post['id'] ?>">Отмена</a>
  </form>
</main>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
