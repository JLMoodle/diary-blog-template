<?php
/**
 * posts/delete.php — удаление (Delete). GET показывает подтверждение, удаляет только POST.
 * Ссылка (GET) ничего не меняет: её могут «дёрнуть» префетч, расширение или поисковый робот.
 */
require __DIR__ . '/../includes/functions.php';
require_csrf();
$user = requireLogin();

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id     = parseId($isPost ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null));
$post   = $id > 0 ? findPost($id) : null;
if ($post === null) {
    abort404();
}
if (!canModify($user, $post)) {
    abort403();
}

if ($isPost) {
    $stmt = db()->prepare('DELETE FROM posts WHERE id = ?');
    $stmt->execute([$id]);

    redirect('posts/index.php?deleted=1');
}

$pageTitle = 'Удаление записи';
$active    = 'posts';
require __DIR__ . '/../includes/header.php';
?>
  <div class="layout">
    <main>
      <h2>Удалить запись?</h2>
      <article class="post">
        <h3><?= e($post['title']) ?></h3>
        <p class="meta">Вместе с записью удалятся её комментарии. Это действие нельзя отменить.</p>
        <form action="<?= e(url('posts/delete.php')) ?>" method="post" class="post-actions">
          <?php csrf_field(); ?>
          <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
          <button type="submit" class="btn-danger">Да, удалить</button>
          <a class="btn btn-light" href="<?= e(url('posts/view.php?id=' . (int) $post['id'])) ?>">Отмена</a>
        </form>
      </article>
    </main>
    <aside>
      <h2>Осторожно</h2>
      <p>Удаление выполняется только запросом POST после подтверждения.</p>
    </aside>
  </div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
