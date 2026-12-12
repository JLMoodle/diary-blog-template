<?php
require dirname(__DIR__) . '/includes/functions.php';

require_login();

$id = (int) ($_GET['id'] ?? 0);

$pageTitle = 'Удаление';

$post = getPost($id);

if ($post === null) {
    http_response_code(404);
    require dirname(__DIR__) . '/includes/header.php';
    echo '<main class="layout"><h2>Запись не найдена</h2></main>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}
// Пользователь может удалить только собственную запись.
if ((int) $post['user_id'] !== currentUserId()) {
    http_response_code(403);
    require dirname(__DIR__) . '/includes/header.php';
    echo '<main class="layout"><h2>Нет доступа к этой записи</h2></main>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}
// Проверка CSRF до выполнения удаления.
require_csrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = db()->prepare('DELETE FROM posts WHERE id = ?');
    $stmt->execute([$id]);

    header('Location: index.php');
    exit;
}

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
