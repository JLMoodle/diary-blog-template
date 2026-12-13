<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Мой дневник';
$basePath = '';

$q = trim((string) ($_GET['q'] ?? ''));
$categorySlug = trim((string) ($_GET['category'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

$totalPosts = getTotalPublishedPosts($q, $categorySlug);
$totalPages = max(1, (int) ceil($totalPosts / PER_PAGE));
if ($page > $totalPages) {
    $page = $totalPages;
}

$posts = getPostsPage($page, $q, $categorySlug);
$categoryCounts = getCategoryCounts();
$currentUserId = current_user_id();

require_once __DIR__ . '/includes/header.php';
?>
<main class="container layout-grid">
  <div class="main-col">
    <section class="card">
      <h2>Поиск и фильтрация</h2>
      <form action="index.php" method="get" class="search-form">
        <?php if ($categorySlug !== ''): ?>
          <input type="hidden" name="category" value="<?= e($categorySlug) ?>">
        <?php endif; ?>
        <input
          type="text"
          name="q"
          placeholder="Поиск по записям (FULLTEXT)..."
          value="<?= e($q) ?>"
        >
        <button type="submit">Найти</button>
        <?php if ($q !== '' || $categorySlug !== ''): ?>
          <a href="index.php" class="muted-link">Сбросить</a>
        <?php endif; ?>
      </form>
    </section>

    <section>
      <h2>Записи (стр. <?= $page ?> из <?= $totalPages ?>)</h2>
      <?php if ($posts === []): ?>
        <article class="card">
          <p>Записей по заданным условиям не найдено.</p>
        </article>
      <?php else: ?>
        <?php foreach ($posts as $post): ?>
          <?php $postId = (int) ($post['id'] ?? 0); ?>
          <article class="card">
            <h3><?= e((string) ($post['title'] ?? '')) ?></h3>
            <div class="post-meta">
              <span>Автор: <?= e((string) ($post['author_name'] ?? '')) ?></span>
              <span>Категория: <?= e((string) ($post['category_name'] ?? '')) ?></span>
              <time datetime="<?= e((string) ($post['created_at'] ?? '')) ?>">
                <?= e((string) ($post['created_at'] ?? '')) ?>
              </time>
            </div>
            <p><?= e((string) ($post['content'] ?? '')) ?></p>
            <div class="post-actions">
              <a href="posts/view.php?id=<?= $postId ?>">Читать</a>
              <?php if (canModifyPost($post, $currentUserId)): ?>
                <a href="posts/edit.php?id=<?= $postId ?>">Изменить</a>
                <a href="posts/delete.php?id=<?= $postId ?>">Удалить</a>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>

      <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Навигация по страницам">
          <?php if ($page > 1): ?>
            <a href="<?= e(buildHomeUrl(['page' => $page - 1])) ?>">&lsaquo; Назад</a>
          <?php endif; ?>

          <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i === $page): ?>
              <span class="current"><?= $i ?></span>
            <?php else: ?>
              <a href="<?= e(buildHomeUrl(['page' => $i])) ?>"><?= $i ?></a>
            <?php endif; ?>
          <?php endfor; ?>

          <?php if ($page < $totalPages): ?>
            <a href="<?= e(buildHomeUrl(['page' => $page + 1])) ?>">Вперёд &rsaquo;</a>
          <?php endif; ?>
        </nav>
      <?php endif; ?>
    </section>
  </div>

  <aside class="sidebar">
    <section class="card">
      <h3>Категории</h3>
      <ul class="category-list">
        <li>
          <a href="<?= e(buildHomeUrl(['category' => null, 'page' => 1])) ?>">
            Все записи
          </a>
        </li>
        <?php foreach ($categoryCounts as $cat): ?>
          <?php $slug = (string) ($cat['slug'] ?? ''); ?>
          <li>
            <a href="<?= e(buildHomeUrl(['category' => $slug, 'page' => 1])) ?>">
              <?= (int) ($cat['cnt'] ?? 0) ?> записей в категории <?= e((string) ($cat['name'] ?? '')) ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  </aside>
</main>
<?php
require_once __DIR__ . '/includes/footer.php';
