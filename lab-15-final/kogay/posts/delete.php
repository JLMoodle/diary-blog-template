<?php
/**
 * posts/delete.php — удаление записи.
 * Удаление выполняется через POST после проверки прав и CSRF.
 */

require dirname(__DIR__) . '/includes/functions.php';

require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    http_response_code(404);
    exit('Запись не найдена.');
}

$post = getPost($id);

if ($post === null) {
    http_response_code(404);
    exit('Запись не найдена.');
}

// Удалять запись может только её автор или администратор.
if (!canManagePost($post)) {
    http_response_code(403);
    exit('Недостаточно прав для удаления этой записи.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    // Повторно получаем запись и проверяем права перед удалением.
    $post = getPost($id);

    if ($post === null) {
        http_response_code(404);
        exit('Запись не найдена.');
    }

    if (!canManagePost($post)) {
        http_response_code(403);
        exit('Недостаточно прав для удаления этой записи.');
    }

    $stmt = db()->prepare('DELETE FROM posts WHERE id = ?');
    $stmt->execute([$id]);

    header('Location: /index.php', true, 303);
    exit;
}

// HTML подключается только после обработки POST.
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