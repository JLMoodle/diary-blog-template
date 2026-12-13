<?php
require dirname(__DIR__) . '/includes/functions.php';

require_login();

$id = (int) ($_GET['id'] ?? 0);
$post = getPost($id);

if ($post === null) {
    http_response_code(404);
    $pageTitle = 'Удаление';
    require dirname(__DIR__) . '/includes/header.php';
    echo '<main class="layout"><h2>Запись не найдена</h2></main>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}

$currentUserId = currentUserId();
if (!isset($post['user_id']) || (int) $post['user_id'] !== $currentUserId) {
    http_response_code(403);
    $pageTitle = 'Доступ запрещён';
    require dirname(__DIR__) . '/includes/header.php';
    echo '<main class="layout"><h2>Недостаточно прав для удаления этой записи</h2></main>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        http_response_code(403);
        echo 'CSRF-проверка не пройдена.';
        exit;
    }

    $stmt = db()->prepare('DELETE FROM posts WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $currentUserId]);

    header('Location: index.php');
    exit;
}

$pageTitle = 'Удаление';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <section>
    <h2>Удалить запись?</h2>
    <p>
      «<?= e($post['title']) ?>»
      удалится безвозвратно. Точно удалить?
    </p>

    <form action="delete.php?id=<?= (int) $post['id'] ?>" method="post">
      <?= csrf_field() ?>
      <button class="btn-danger" type="submit">Удалить</button>
      <a class="btn" href="view.php?id=<?= (int) $post['id'] ?>">Отмена</a>
    </form>
  </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
