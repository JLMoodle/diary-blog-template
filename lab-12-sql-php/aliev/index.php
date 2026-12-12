<?php
/**
 * index.php — главная (лаба 12): записи с автором и категорией одним JOIN,
 * счётчики категорий (GROUP BY), FULLTEXT-поиск, пагинация и свежие комментарии.
 * Фильтры q и category не теряются при переходе между страницами.
 */

require __DIR__ . '/includes/functions.php';

$q        = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$page     = max(1, (int) ($_GET['page'] ?? 1));

// FULLTEXT в InnoDB не ищет слова короче 3 символов — предупреждаем и не ищем
$searchNote = '';
if ($q !== '' && mb_strlen($q) < 3) {
    $searchNote = 'Для поиска нужно минимум 3 символа.';
    $q = '';
}

$filters = ['q' => $q, 'category' => $category];

$total = countPosts($filters);
$pages = max(1, (int) ceil($total / POSTS_PER_PAGE));
$page  = min($page, $pages); // page=999 показывает последнюю страницу, а не пустоту

$posts          = getPostsWithMeta($page, $filters);
$categoryCounts = getCategoryCounts();
$recentComments = getRecentComments(5);

$pageTitle = 'Главная';
require __DIR__ . '/includes/header.php';
?>
<main class="layout">
  <section class="posts">
    <h2>Последние записи</h2>

    <form action="index.php" method="get">
      <div class="frm-row">
        <label for="q">Поиск по записям</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Например: PHP">
        <?php if ($category !== ''): ?>
          <input type="hidden" name="category" value="<?= e($category) ?>">
        <?php endif; ?>
      </div>
      <button type="submit">Найти</button>
    </form>

    <?php if ($searchNote !== ''): ?>
      <p class="flash flash-error"><?= e($searchNote) ?></p>
    <?php endif; ?>

    <?php if ($q !== '' || $category !== ''): ?>
      <p class="flash">
        Найдено записей: <?= $total ?>.
        <a href="index.php">Сбросить фильтры</a>
      </p>
    <?php endif; ?>

    <?php if (count($posts) === 0): ?>
      <p class="empty">Записей не найдено.</p>
    <?php endif; ?>

    <?php foreach ($posts as $post): ?>
      <article class="post">
        <h3><a href="posts/view.php?id=<?= (int) $post['id'] ?>"><?= e($post['title']) ?></a></h3>
        <time datetime="<?= e($post['created_at']) ?>"><?= e($post['created_at']) ?></time>
        <p><?= e(mb_strimwidth($post['content'], 0, 200, '…')) ?></p>
        <span class="category">
          <?= e($post['category_name'] ?? 'Без категории') ?> · <?= e($post['author_name'] ?? 'автор неизвестен') ?>
        </span>
      </article>
    <?php endforeach; ?>

    <?php if ($pages > 1): ?>
      <nav class="pagination" aria-label="Страницы">
        <?php if ($page > 1): ?>
          <a href="<?= e(buildUrl(['q' => $q, 'category' => $category, 'page' => $page - 1])) ?>">‹ Назад</a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $pages; $i++): ?>
          <?php if ($i === $page): ?>
            <span class="page" aria-current="page"><?= $i ?></span>
          <?php else: ?>
            <a href="<?= e(buildUrl(['q' => $q, 'category' => $category, 'page' => $i])) ?>"><?= $i ?></a>
          <?php endif; ?>
        <?php endfor; ?>

        <?php if ($page < $pages): ?>
          <a href="<?= e(buildUrl(['q' => $q, 'category' => $category, 'page' => $page + 1])) ?>">Вперёд ›</a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  </section>

  <aside>
    <h2>Категории</h2>
    <ul>
      <?php foreach ($categoryCounts as $item): ?>
        <li>
          <a href="<?= e(buildUrl(['q' => $q, 'category' => $item['slug']])) ?>">
            <?= e($item['name']) ?> (<?= (int) $item['cnt'] ?>)
          </a>
        </li>
      <?php endforeach; ?>
    </ul>

    <?php if (count($recentComments) > 0): ?>
      <h2 class="aside-title">Свежие комментарии</h2>
      <ul class="comments">
        <?php foreach ($recentComments as $comment): ?>
          <li>
            <small><?= e(mb_strimwidth($comment['content'], 0, 80, '…')) ?></small><br>
            <em>
              <a href="posts/view.php?id=<?= (int) $comment['post_id'] ?>"><?= e($comment['post_title']) ?></a>
              <?php if ($comment['author_name'] !== null): ?>
                · <?= e($comment['author_name']) ?>
              <?php endif; ?>
            </em>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </aside>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
