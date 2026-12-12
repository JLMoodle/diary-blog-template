<?php
/**
 * posts/delete.php — удаление записи (DELETE, лаба 11).
 * Удаление — НЕ простая ссылка (GET), а отдельная страница-подтверждение
 * с POST-формой: изменение состояния должно идти через POST, а не через
 * GET-переход (префетч/поисковик/F5 без спроса «дёрнут» ссылку).
 */

require dirname(__DIR__) . '/includes/functions.php';

// Запись проверяется ДО разбора метода: неверный id даёт 404 и на GET, и на POST.
$id   = postIdFromQuery();
$post = $id > 0 ? getPost($id) : null;
if ($post === null) {
    abortNotFound();
}

requireLogin();
requireCanModify($post);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $stmt = db()->prepare('DELETE FROM posts WHERE id = ?');
    $stmt->execute([$id]);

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