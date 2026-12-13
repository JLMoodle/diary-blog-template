<?php
/**
 * posts/view.php — просмотр записи по id.
 * Черновики доступны только автору и администратору.
 */

require dirname(__DIR__) . '/includes/functions.php';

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

// Опубликованные записи доступны всем.
// Черновики — только автору или администратору.
if (
    $post['status'] !== 'published'
    && !canManagePost($post)
) {
    http_response_code(403);
    exit('У вас нет доступа к этой записи.');
}

$pageTitle = $post['title'];
require dirname(__DIR__) . '/includes/header.php';
?>

<main class="layout">
  <section>
    <article class="post">
      <h2><?= e($post['title']) ?></h2>
      <time datetime="<?= e($post['created_at']) ?>"><?= e($post['created_at']) ?></time>
      <p><?= nl2br(e($post['content'])) ?></p>

      <?php if (canManagePost($post)): ?>
        <p>
          <a href="edit.php?id=<?= (int) $post['id'] ?>">Изменить</a>
          · <a href="delete.php?id=<?= (int) $post['id'] ?>">Удалить</a>
        </p>
      <?php endif; ?>

      <p><a href="/index.php">К списку записей</a></p>
    </article>
  </section>
</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>