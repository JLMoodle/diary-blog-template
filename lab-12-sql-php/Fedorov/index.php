<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Главная';

$q = trim((string) ($_GET['q'] ?? ''));
$categorySlug = trim((string) ($_GET['category'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

$totalPosts = getTotalPostsCount($q, $categorySlug);
$totalPages = max(1, (int) ceil($totalPosts / PER_PAGE));
if ($page > $totalPages) {
    $page = $totalPages;
}

$posts = getPostsWithMeta($page, $q, $categorySlug);
$categoryCounts = getCategoryCounts();
$recentComments = getRecentComments(5);

require_once __DIR__ . '/includes/header.php';
?>
<main class="container layout-grid">
  <div class="main-col">
    <section class="card">
      <h2>Поиск по записям</h2>
      <form action="index.php" method="get" class="search-form">
        <?php if ($categorySlug !== ''): ?>
          <input type="hidden" name="category" value="<?= e($categorySlug) ?>">
        <?php endif; ?>
        <input
          type="text"
          name="q"
          placeholder="Полнотекстовый поиск..."
          value="<?= e($q) ?>"
        >
        <button type="submit">Найти</button>
        <?php if ($q !== '' || $categorySlug !== ''): ?>
          <a href="index.php" class="reset-link">Сбросить фильтры</a>
        <?php endif; ?>
      </form>
    </section>

    <section>
      <h2>Записи (стр. <?= $page ?> из <?= $totalPages ?>)</h2>
      <?php if ($posts === []): ?>
        <article class="card">
          <p>Записей не найдено.</p>
        </article>
      <?php else: ?>
        <?php foreach ($posts as $post): ?>
          <article class="card">
            <h3><?= e((string) ($post['title'] ?? '')) ?></h3>
            <div class="post-meta">
              <time datetime="<?= e((string) ($post['created_at'] ?? '')) ?>">
                <?= e((string) ($post['created_at'] ?? '')) ?>
              </time>
              <span>Категория: <?= e((string) ($post['category_name'] ?? '')) ?></span>
              <span>Автор: <?= e((string) ($post['author_name'] ?? '')) ?></span>
            </div>
            <p><?= e((string) ($post['content'] ?? '')) ?></p>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>

      <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Пагинация">
          <?php if ($page > 1): ?>
            <a href="<?= e(buildQueryUrl(['page' => $page - 1])) ?>">&laquo; Назад</a>
          <?php endif; ?>

          <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i === $page): ?>
              <span class="current"><?= $i ?></span>
            <?php else: ?>
              <a href="<?= e(buildQueryUrl(['page' => $i])) ?>"><?= $i ?></a>
            <?php endif; ?>
          <?php endfor; ?>

          <?php if ($page < $totalPages): ?>
            <a href="<?= e(buildQueryUrl(['page' => $page + 1])) ?>">Вперёд &raquo;</a>
          <?php endif; ?>
        </nav>
      <?php endif; ?>
    </section>
  </div>

  <aside class="sidebar">
    <section class="card">
      <h3>Категории</h3>
      <ul class="sidebar-list">
        <li>
          <a href="<?= e(buildQueryUrl(['category' => null, 'page' => 1])) ?>">
            Все категории
          </a>
        </li>
        <?php foreach ($categoryCounts as $item): ?>
          <?php $slug = (string) ($item['slug'] ?? ''); ?>
          <li>
            <a href="<?= e(buildQueryUrl(['category' => $slug, 'page' => 1])) ?>">
              <?= (int) ($item['cnt'] ?? 0) ?> записей в категории <?= e((string) ($item['name'] ?? '')) ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>

    <section class="card">
      <h3>Последние комментарии</h3>
      <?php if ($recentComments === []): ?>
        <p class="muted">Комментариев пока нет.</p>
      <?php else: ?>
        <ul class="sidebar-list">
          <?php foreach ($recentComments as $comment): ?>
            <li class="comment-item">
              <p><?= e((string) ($comment['body'] ?? '')) ?></p>
              <div class="comment-meta">
                <span>к записи: <?= e((string) ($comment['title'] ?? '')) ?></span>
                <time datetime="<?= e((string) ($comment['created_at'] ?? '')) ?>">
                  <?= e((string) ($comment['created_at'] ?? '')) ?>
                </time>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </aside>
</main>
<?php
require_once __DIR__ . '/includes/footer.php';
