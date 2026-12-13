<?php
require __DIR__ . '/includes/functions.php';

$q = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 5;

$posts = getPostsWithMeta($page, $perPage, $q, $category);
$total = getTotalPostsCount($q, $category);
$totalPages = (int)ceil($total / $perPage);
$categories = getCategoryCounts();
$recentComments = getRecentComments();

$pageTitle = 'Главная';
require __DIR__ . '/includes/header.php';
?>
<main class="layout">
  <section class="posts">
    <h2>Последние записи</h2>

    <form action="index.php" method="get">
      <div class="frm-row">
        <input type="hidden" name="category" value="<?= e($category) ?>">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Поиск по записям…">
        <button type="submit">Поиск</button>
      </div>
    </form>

    <?php if (count($posts) === 0): ?>
      <p class="empty">Записей не найдено.</p>
    <?php endif; ?>

    <?php foreach ($posts as $post): ?>
      <article class="post">
        <h3><?= e($post['title']) ?></h3>
        <p class="meta">
          <time datetime="<?= e($post['created_at']) ?>"><?= e($post['created_at']) ?></time>
          · Автор: <?= e($post['author_name']) ?>
          · Категория: <?= e($post['category_name']) ?>
        </p>
        <p><?= e($post['content']) ?></p>
      </article>
    <?php endforeach; ?>

    <!-- Пагинация -->
    <?php if ($totalPages > 1): ?>
      <nav class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <?php
            $params = ['page' => $i];
            if ($q !== '') $params['q'] = $q;
            if ($category !== '') $params['category'] = $category;
            $link = 'index.php?' . http_build_query($params);
          ?>
          <a href="<?= e($link) ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  </section>

  <aside>
    <h2>Категории</h2>
    <ul>
      <li><a href="index.php?<?= e(http_build_query(['q' => $q])) ?>">Все категории</a></li>
      <?php foreach ($categories as $cat): ?>
        <li>
          <a href="index.php?<?= e(http_build_query(['q' => $q, 'category' => $cat['slug']])) ?>"><?= e($cat['name']) ?></a>
          <span class="count">(<?= $cat['cnt'] ?>)</span>
        </li>
      <?php endforeach; ?>
    </ul>

    <h2>Свежие комментарии</h2>
    <ul>
      <?php foreach ($recentComments as $comment): ?>
        <li>
          <p><?= e($comment['content']) ?></p>
          <small><?= e($comment['title']) ?> — <?= e($comment['created_at']) ?></small>
        </li>
      <?php endforeach; ?>
    </ul>
  </aside>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>