<?php
require_once __DIR__ . '/includes/functions.php';

$page = max(1, (int)($_GET['page'] ?? 1));
$category = isset($_GET['category']) && trim((string)$_GET['category']) !== '' ? trim((string)$_GET['category']) : null;
$q = isset($_GET['q']) && trim((string)$_GET['q']) !== '' ? trim((string)$_GET['q']) : null;

$totalPosts = getTotalPostsCount($category, $q);
$totalPages = max(1, (int)ceil($totalPosts / PER_PAGE));
if ($page > $totalPages) {
    $page = $totalPages;
}

$posts = getPostsWithMeta($page, PER_PAGE, $category, $q);
$categoryCounts = getCategoryCounts();
$recentComments = getRecentComments(5);

$pageTitle = 'Главная — Мой дневник';
require_once __DIR__ . '/includes/header.php';
?>
<main class="layout">
  <section class="posts">
    <h2>Записи</h2>
    <form method="get" action="index.php" class="search-form" style="margin-bottom: 1rem;">
      <?php if ($category !== null): ?>
        <input type="hidden" name="category" value="<?= e($category) ?>">
      <?php endif; ?>
      <input type="text" name="q" value="<?= e($q ?? '') ?>" placeholder="Поиск (FULLTEXT)...">
      <button type="submit">Найти</button>
      <?php if ($category !== null || $q !== null): ?>
        <a href="index.php">Сбросить фильтры</a>
      <?php endif; ?>
    </form>

    <?php if (count($posts) === 0): ?>
      <p class="empty">Записей не найдено.</p>
    <?php endif; ?>

    <?php foreach ($posts as $post): ?>
      <article class="post">
        <h3><?= e($post['title'] ?? '') ?></h3>
        <p class="meta">
          Автор: <strong><?= e($post['author_name'] ?? '') ?></strong> ·
          Категория: <strong><?= e($post['category_name'] ?? '') ?></strong> ·
          <time datetime="<?= e($post['created_at'] ?? '') ?>"><?= e($post['created_at'] ?? '') ?></time>
        </p>
        <p><?= e(mb_strimwidth((string)($post['content'] ?? ''), 0, 220, '...')) ?></p>
      </article>
    <?php endforeach; ?>

    <?php if ($totalPages > 1): ?>
      <nav class="pagination" aria-label="Пагинация">
        <?php if ($page > 1): ?>
          <a href="<?= e(buildPageUrl($page - 1, $category, $q)) ?>">&lsaquo; Назад</a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <?php if ($i === $page): ?>
            <strong><?= $i ?></strong>
          <?php else: ?>
            <a href="<?= e(buildPageUrl($i, $category, $q)) ?>"><?= $i ?></a>
          <?php endif; ?>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
          <a href="<?= e(buildPageUrl($page + 1, $category, $q)) ?>">Вперёд &rsaquo;</a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  </section>

  <aside>
    <h2>Категории</h2>
    <ul>
      <?php foreach ($categoryCounts as $cat): ?>
        <li>
          <a href="<?= e(buildPageUrl(1, (string)$cat['slug'], $q)) ?>">
            <?= (int)($cat['cnt'] ?? 0) ?> записей в категории <?= e($cat['name'] ?? '') ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>

    <?php if (count($recentComments) > 0): ?>
      <h2 style="margin-top: 1rem;">Последние комментарии</h2>
      <ul>
        <?php foreach ($recentComments as $comment): ?>
          <li>
            <small><?= e($comment['content'] ?? '') ?></small><br>
            <em><?= e($comment['post_title'] ?? '') ?></em>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </aside>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
