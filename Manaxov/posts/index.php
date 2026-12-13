<?php
/**
 * posts/index.php — READ списка записей (лаба 11).
 * Гость видит только опубликованные; автор — ещё и свои черновики; админ — все (MAN-01).
 */

require dirname(__DIR__) . '/includes/functions.php';

$pageTitle  = 'Все записи';
$activePage = 'posts';
$total      = getAllPostsCount();
$perPage    = 10;
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
$posts      = getAllPostsPage($page, $perPage);
require dirname(__DIR__) . '/includes/header.php';
?>
  <div class="layout layout-single">
    <main>
      <section class="posts">
        <h2>Все записи (<?= $total ?>)</h2>
        <?php if (isLoggedIn()): ?><p><a class="btn" href="add.php">Новая запись</a></p><?php endif; ?>

        <?php if (count($posts) === 0): ?>
          <p class="empty">Записей пока нет.</p>
        <?php endif; ?>

        <?php foreach ($posts as $post): ?>
          <article class="post">
            <h3><a href="view.php?id=<?= (int) $post['id'] ?>"><?= e($post['title']) ?></a></h3>
            <time datetime="<?= e(substr($post['created_at'], 0, 10)) ?>"><?= e(formatDate(substr($post['created_at'], 0, 10))) ?></time>
            <span class="tag"><?= e($post['category_name']) ?></span>
            <?php if ($post['status'] === 'draft'): ?><span class="tag draft">Черновик</span><?php endif; ?>
            <p><?= e(mb_strimwidth($post['content'], 0, 160, '…')) ?></p>
            <p class="actions">
              <a href="view.php?id=<?= (int) $post['id'] ?>">Читать</a>
              <?php if (canModify($post['user_id'] === null ? null : (int) $post['user_id'])): ?>
                <a href="edit.php?id=<?= (int) $post['id'] ?>">Изменить</a>
                <a class="danger" href="delete.php?id=<?= (int) $post['id'] ?>">Удалить</a>
              <?php endif; ?>
            </p>
          </article>
        <?php endforeach; ?>

        <?php if ($totalPages > 1): ?>
          <nav class="pagination" aria-label="Страницы">
            <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>">‹ Назад</a><?php endif; ?>
            <?php foreach (paginationWindow($page, $totalPages) as $n): ?>
              <?php if ($n === null): ?><span class="gap">…</span>
              <?php elseif ($n === $page): ?><span class="current"><?= $n ?></span>
              <?php else: ?><a href="?page=<?= $n ?>"><?= $n ?></a><?php endif; ?>
            <?php endforeach; ?>
            <?php if ($page < $totalPages): ?><a href="?page=<?= $page + 1 ?>">Вперёд ›</a><?php endif; ?>
          </nav>
        <?php endif; ?>
      </section>
    </main>
  </div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
