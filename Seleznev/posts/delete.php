<?php
/**
 * posts/delete.php — подтверждение и удаление публикации.
 * Удаление производится исключительно через POST.
 */

require dirname(__DIR__) . '/includes/functions.php';
// Проверяем CSRF-токен до выполнения удаления
require_csrf();
// Удаление доступно только авторизованным пользователям
require_login();

$id = (int) ($_GET['id'] ?? 0);

// Проверяем существование публикации
$post = getPost($id);

if ($post === null) {
    http_response_code(404);
    $pageTitle = 'Не найдено';

    require dirname(__DIR__) . '/includes/header.php';

    echo '<main class="layout">';
    echo '<section><h2>Запись не найдена</h2>';
    echo '<a href="index.php">К списку записей</a>';
    echo '</section></main>';

    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}
// Проверяем, имеет ли пользователь право удалять эту публикацию
require_post_manager($post);

// Удаляем только при POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $stmt = db()->prepare(
        'DELETE FROM posts WHERE id = ?'
    );

    $stmt->execute([$id]);

    // Возвращаемся к списку публикаций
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