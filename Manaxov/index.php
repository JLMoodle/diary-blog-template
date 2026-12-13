<?php
/**
 * index.php — главная (лаба 14): JOIN, счётчики категорий, свежие комментарии,
 * пагинация (?page=N), FULLTEXT-поиск (?q=) и фильтр (?category=).
 * Лаба 13: живой поиск (debounce), делегирование кликов на #posts, рендер через DocumentFragment.
 * Пользовательские значения выводятся ТОЛЬКО через e(), в SQL — только параметрами.
 */

require __DIR__ . '/includes/functions.php';

$pageTitle  = 'Главная';
$activePage = 'home';

$q        = trim($_GET['q'] ?? '');
$category = $_GET['category'] ?? '';
if (!is_string($category) || !array_key_exists($category, getCategories())) {
    $category = '';                      // неизвестная категория игнорируется
}

$total      = getTotalPostsCount($q, $category);
$totalPages = max(1, (int) ceil($total / PER_PAGE));
$page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);   // 1..totalPages

$posts          = getPostsWithMeta($page, $q, $category);   // один запрос: записи + автор + категория + комментарии
$categoryCounts = getCategoryCounts();                      // один запрос с GROUP BY
$recent         = getRecentComments(5);                     // один запрос с JOIN

require __DIR__ . '/includes/header.php';
?>
  <div class="layout">
    <main>
      <section class="posts">
        <h2>Последние записи</h2>

        <form action="index.php" method="get" class="search" id="search-form">
          <input type="search" id="search" name="q" value="<?= e($q) ?>" placeholder="Поиск по записям…" aria-label="Поиск" autocomplete="off">
          <?php if ($category !== ''): ?>
            <input type="hidden" name="category" value="<?= e($category) ?>">
          <?php endif; ?>
          <button type="submit">Поиск</button>
        </form>

        <?php if ($q !== '' || $category !== ''): ?>
          <p class="found">
            Найдено записей: <?= $total ?>
            <?php if ($q !== ''): ?>по запросу «<?= e($q) ?>»<?php endif; ?>
            <?php if ($category !== ''): ?>в категории «<?= e(categoryLabel($category)) ?>»<?php endif; ?>
            — <a href="index.php">сбросить</a>
          </p>
        <?php endif; ?>

        <p class="live-status" id="live-status" role="status" aria-live="polite" hidden></p>

        <div id="posts">
        <?php if (count($posts) === 0): ?>
          <p class="empty">Записей не найдено.</p>
        <?php endif; ?>

        <?php foreach ($posts as $post): ?>
          <article class="post" data-id="<?= (int) $post['id'] ?>">
            <img class="cover" src="/img/cover-<?= e($post['category']) ?>.svg" alt="" width="120" height="80" loading="lazy">
            <h3><a href="posts/view.php?id=<?= (int) $post['id'] ?>"><?= e($post['title']) ?></a></h3>
            <time datetime="<?= e($post['date']) ?>"><?= e(formatDate($post['date'])) ?></time>
            <span class="tag"><?= e($post['category_name']) ?></span>
            <?php if ($post['author_name'] !== null): ?><span class="author">Автор: <?= e($post['author_name']) ?></span><?php endif; ?>
            <p class="content"><?= e($post['content']) ?></p>
            <p class="actions">
              <a href="posts/view.php?id=<?= (int) $post['id'] ?>">Читать</a>
              <span class="comments-count">Комментариев: <?= (int) $post['comments_count'] ?></span>
              <button type="button" class="btn-like" data-action="like" data-id="<?= (int) $post['id'] ?>" aria-pressed="false">♡ <span class="like-label">В закладки</span></button>
              <button type="button" class="btn-toggle" data-action="toggle" data-id="<?= (int) $post['id'] ?>" aria-expanded="true">Свернуть</button>
              <?php if (canModify($post['user_id'] === null ? null : (int) $post['user_id'])): ?>
                <a href="posts/edit.php?id=<?= (int) $post['id'] ?>">Изменить</a>
                <a class="danger" href="posts/delete.php?id=<?= (int) $post['id'] ?>">Удалить</a>
              <?php endif; ?>
            </p>
          </article>
        <?php endforeach; ?>
        </div><!-- /#posts -->

        <?php if ($totalPages > 1): ?>
          <nav class="pagination" id="pagination" aria-label="Страницы">
            <?php if ($page > 1): ?>
              <a href="<?= e(pageUrl('index.php', $page - 1, $q, $category)) ?>" rel="prev">‹ Назад</a>
            <?php endif; ?>
            <?php foreach (paginationWindow($page, $totalPages) as $n): ?>
              <?php if ($n === null): ?>
                <span class="gap">…</span>
              <?php elseif ($n === $page): ?>
                <span class="current" aria-current="page"><?= $n ?></span>
              <?php else: ?>
                <a href="<?= e(pageUrl('index.php', $n, $q, $category)) ?>"><?= $n ?></a>
              <?php endif; ?>
            <?php endforeach; ?>
            <?php if ($page < $totalPages): ?>
              <a href="<?= e(pageUrl('index.php', $page + 1, $q, $category)) ?>" rel="next">Вперёд ›</a>
            <?php endif; ?>
          </nav>
          <p class="page-info" id="page-info">Страница <?= $page ?> из <?= $totalPages ?></p>
        <?php endif; ?>
      </section>
    </main>

    <aside>
      <h2>Категории</h2>
      <ul>
        <li><a href="index.php"<?= $category === '' ? ' class="active"' : '' ?>>Все записи</a></li>
        <?php foreach ($categoryCounts as $row): ?>
          <li>
            <a href="index.php?category=<?= e(urlencode($row['slug'])) ?>"<?= $category === $row['slug'] ? ' class="active"' : '' ?>><?= e($row['name']) ?> <span class="count"><?= (int) $row['cnt'] ?></span></a>
          </li>
        <?php endforeach; ?>
      </ul>

      <h2 class="aside-title">Свежие комментарии</h2>
      <ul class="recent">
        <?php foreach ($recent as $c): ?>
          <li>
            <a href="posts/view.php?id=<?= (int) $c['post_id'] ?>">
              <span class="recent-text"><?= e(mb_strimwidth($c['content'], 0, 60, '…')) ?></span>
              <span class="recent-meta"><?= e($c['username'] ?? 'гость') ?> · <?= e($c['title']) ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </aside>
  </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
