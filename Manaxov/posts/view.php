<?php
/**
 * posts/view.php?id=N — READ одной записи (лаба 11).
 * Несуществующий id -> 404 и понятное сообщение, страница не падает.
 * Чужой черновик для гостя/другого пользователя -> тоже 404 (MAN-01):
 * так страница не выдаёт ни текст, ни сам факт существования черновика.
 */

require dirname(__DIR__) . '/includes/functions.php';

$id   = (int) ($_GET['id'] ?? 0);
$post = getPost($id);
if ($post === null || !canViewPost($post)) {
    notFound();
}

$pageTitle  = $post['title'];
$activePage = 'posts';
require dirname(__DIR__) . '/includes/header.php';
?>
  <div class="layout layout-single">
    <main>
      <article class="card">
        <h2><?= e($post['title']) ?></h2>
        <p class="post-meta">
          <time datetime="<?= e(substr($post['created_at'], 0, 10)) ?>"><?= e(formatDate(substr($post['created_at'], 0, 10))) ?></time>
          <span class="tag"><?= e($post['category_name']) ?></span>
          <?php if ($post['status'] === 'draft'): ?><span class="tag draft">Черновик</span><?php endif; ?>
          <?php if ($post['author'] !== null): ?><span>Автор: <?= e($post['author']) ?></span><?php endif; ?>
        </p>
        <div class="post-body"><?= e($post['content']) ?></div>
        <p class="actions">
          <a href="index.php">← Все записи</a>
          <?php if (canModify($post['user_id'] === null ? null : (int) $post['user_id'])): ?>
            <a href="edit.php?id=<?= (int) $post['id'] ?>">Изменить</a>
            <a class="danger" href="delete.php?id=<?= (int) $post['id'] ?>">Удалить</a>
          <?php endif; ?>
        </p>
      </article>
    </main>
  </div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
