<?php
require __DIR__ . '/includes/functions.php';

$pageTitle = 'Главная';
require __DIR__ . '/includes/header.php';

$q        = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$category = $category !== '' ? $category : null;
$page     = max(1, (int) ($_GET['page'] ?? 1));

$totalPosts = getTotalPostsCount($category, $q);
$totalPages = max(1, (int) ceil($totalPosts / PER_PAGE));
if ($page > $totalPages) {
    $page = $totalPages;
}
$posts = getPostsWithMeta($page, $category, $q);

$categoryCounts = getCategoryCounts();
$recentComments = getRecentComments();
$currentUserId  = currentUserId();
?>
<main class="layout">
  <section class="posts">
    <h2>Последние записи</h2>

    <form class="search-form" action="index.php" method="get">
      <?php if ($category !== null): ?>
        <input type="hidden" name="category" value="<?= e($category) ?>">
      <?php endif; ?>
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Поиск по записям…">
      <button type="submit">Поиск</button>
    </form>

    <?php if (count($posts) === 0): ?>
      <p class="empty">Записей пока нет.</p>
    <?php endif; ?>

    <?php foreach ($posts as $post): ?>
      <article class="post">
        <h3><?= e($post['title']) ?></h3>
        <img src="img/preview.jpg" alt="Превью записи" loading="lazy">
        <?php $postDate = (string) ($post['created_at'] ?? ''); ?>
        <p class="post-meta">
          <time datetime="<?= e($postDate) ?>"><?= e($postDate) ?></time>
          <?php if (!empty($post['author_name'])): ?>
            <span class="author"><?= e((string) $post['author_name']) ?></span>
          <?php endif; ?>
          <?php if (!empty($post['category_name'])): ?>
            <span class="category"><?= e((string) $post['category_name']) ?></span>
          <?php endif; ?>
        </p>
        <p><?= e($post['content']) ?></p>

        <div class="post-actions">
          <a class="read-more" href="posts/view.php?id=<?= (int) $post['id'] ?>">Читать</a>
          <?php if ($currentUserId !== null && isPostOwner($post, $currentUserId)): ?>
            <a href="posts/edit.php?id=<?= (int) $post['id'] ?>">Изменить</a>
            <a href="posts/delete.php?id=<?= (int) $post['id'] ?>">Удалить</a>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>

    <?php if ($totalPages > 1): ?>
      <nav class="pagination" aria-label="Пагинация">
        <?php if ($page > 1): ?>
          <a href="<?= e(buildPageUrl($page - 1, $q, $category)) ?>">‹ Назад</a>
        <?php endif; ?>

        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <?php if ($p === $page): ?>
            <span class="current" aria-current="page"><?= $p ?></span>
          <?php else: ?>
            <a href="<?= e(buildPageUrl($p, $q, $category)) ?>"><?= $p ?></a>
          <?php endif; ?>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
          <a href="<?= e(buildPageUrl($page + 1, $q, $category)) ?>">Вперёд ›</a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  </section>

  <aside>
  <h2>Категории</h2>
    <ul class="category-list">
      <?php foreach ($categoryCounts as $cat): ?>
        <?php
          $slug = (string) $cat['slug'];
          $cnt  = (int) $cat['cnt'];
          $name = (string) $cat['name'];
          $isActive = ($category === $slug);
        ?>
        <li>
          <a
            class="category-pill <?= $isActive ? 'active' : '' ?>"
            href="<?= e(buildPageUrl(1, $q, $isActive ? null : $slug)) ?>"
          >
            <span class="category-name"><?= e($name) ?></span>
            <span class="category-count"><?= $cnt ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
    <h2 class="sidebar-subtitle">Последние комментарии</h2>
    <?php if (count($recentComments) === 0): ?>
      <p class="empty">Комментариев пока нет.</p>
    <?php else: ?>
      <ul class="recent-comments">
        <?php foreach ($recentComments as $comment): ?>
          <li>
            <a href="posts/view.php?id=<?= (int) $comment['post_id'] ?>">
              <?= e((string) $comment['title']) ?>
            </a>
            <p><?= e((string) $comment['body']) ?></p>
            <time datetime="<?= e((string) $comment['created_at']) ?>">
              <?= e((string) $comment['created_at']) ?>
            </time>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <p class="smile-note">улыбайся почаще^_^</p>
  </aside>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>