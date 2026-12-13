<?php
/**
 * index.php — главная (лабы 12–13): JOIN автора и категории, счётчики GROUP BY,
 * пагинация с сохранением фильтров, FULLTEXT-поиск, свежие комментарии.
 */
require __DIR__ . '/includes/functions.php';

$pageTitle = 'Главная';
$active    = 'home';

$filters = readFilters($_GET);
$total   = getTotalPostsCount($filters);
$pages   = max(1, (int) ceil($total / PER_PAGE));
$page    = min($filters['page'], $pages);            // страница за пределами диапазона — последняя

$posts          = getPostsWithMeta($filters, $page);
$categoryCounts = getCategoryCounts();
$recent         = getRecentComments();
$user           = currentUser();

require __DIR__ . '/includes/header.php';
?>
  <div class="layout">
    <main>
      <section>
        <h2>Последние записи</h2>

        <form class="search-form" action="<?= e(url('index.php')) ?>" method="get">
          <input type="search" id="search-input" name="q" value="<?= e($filters['q']) ?>" placeholder="Поиск по записям…" aria-label="Поиск">
          <?php if ($filters['category'] !== ''): ?>
            <input type="hidden" name="category" value="<?= e($filters['category']) ?>">
          <?php endif; ?>
          <button type="submit">Найти</button>
        </form>

        <?php if ($filters['q'] !== '' || $filters['category'] !== ''): ?>
          <p class="status-line">
            Найдено записей: <?= $total ?>
            <?= $filters['q'] !== '' ? '· запрос «' . e($filters['q']) . '»' : '' ?>
            <?= $filters['category'] !== '' ? '· категория «' . e($filters['category']) . '»' : '' ?>
            · <a href="<?= e(url('index.php')) ?>">сбросить</a>
          </p>
        <?php endif; ?>

        <p id="live-status" class="status-line" role="status" aria-live="polite"></p>

        <div id="posts-container">
          <?php if (count($posts) === 0): ?>
            <p class="empty">Записей не найдено.</p>
          <?php endif; ?>

          <?php foreach ($posts as $post): ?>
            <article class="post">
              <img class="cover" src="<?= e(url('img/cat-' . ($post['category_slug'] ?? 'none') . '.svg')) ?>" alt="" width="72" height="72" loading="lazy">
              <span class="badge"><?= e($post['category_name'] ?? 'Без категории') ?></span>
              <h3><a href="<?= e(url('posts/view.php?id=' . (int) $post['id'])) ?>"><?= e($post['title']) ?></a></h3>
              <time datetime="<?= e($post['created_at']) ?>"><?= e(formatDate($post['created_at'])) ?> · <?= e($post['author_name'] ?? 'автор удалён') ?></time>
              <p class="excerpt" data-full="<?= e($post['content']) ?>"><?= e(mb_strimwidth($post['content'], 0, 220, '…')) ?></p>
              <div class="post-actions">
                <a class="btn" href="<?= e(url('posts/view.php?id=' . (int) $post['id'])) ?>">Читать</a>
                <?php if (canModify($user, $post)): ?>
                  <a class="btn btn-light" href="<?= e(url('posts/edit.php?id=' . (int) $post['id'])) ?>">Изменить</a>
                  <a class="btn btn-danger" href="<?= e(url('posts/delete.php?id=' . (int) $post['id'])) ?>">Удалить</a>
                <?php endif; ?>
                <button type="button" class="btn btn-light" data-action="expand">Развернуть</button>
                <button type="button" class="btn btn-light" data-action="copy-link" data-href="<?= e(url('posts/view.php?id=' . (int) $post['id'])) ?>">Копировать ссылку</button>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <nav class="pagination" aria-label="Страницы">
          <?php foreach (paginationItems($page, $pages) as $item): ?>
            <?php if ($item['type'] === 'link'): ?>
              <a href="<?= e(pageUrl($filters, $item['page'])) ?>"><?= e($item['label']) ?></a>
            <?php elseif ($item['type'] === 'current'): ?>
              <span class="current" aria-current="page"><?= e($item['label']) ?></span>
            <?php else: ?>
              <span class="disabled"><?= e($item['label']) ?></span>
            <?php endif; ?>
          <?php endforeach; ?>
        </nav>
      </section>
    </main>

    <aside>
      <h2>Категории</h2>
      <ul>
        <?php foreach ($categoryCounts as $category): ?>
          <li><a href="<?= e(url('index.php?category=' . $category['slug'])) ?>"><?= e($category['name']) ?> <span class="count"><?= (int) $category['cnt'] ?></span></a></li>
        <?php endforeach; ?>
      </ul>

      <div class="recent-comments">
        <h2>Свежие комментарии</h2>
        <ul>
          <?php foreach ($recent as $comment): ?>
            <li>
              <?= e(mb_strimwidth($comment['content'], 0, 70, '…')) ?>
              <small><?= e($comment['username'] ?? 'аноним') ?> · <a href="<?= e(url('posts/view.php?id=' . (int) $comment['post_id'])) ?>"><?= e(mb_strimwidth($comment['title'], 0, 28, '…')) ?></a></small>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </aside>
  </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
