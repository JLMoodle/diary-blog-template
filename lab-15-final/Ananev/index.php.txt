<?php
require __DIR__ . '/includes/functions.php';
$pageTitle = 'Главная';
require __DIR__ . '/includes/header.php';

$q = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1)); 

$posts = getPostsWithMeta($page, $q, $category);
$totalPosts = getTotalPostsCount($q, $category);
$totalPages = ceil($totalPosts / PER_PAGE);
$categories = getCategoryCounts();
?>

<div class="layout">
  <main>
    <section>
      <h2>Последние записи</h2>
      
      <form action="index.php" method="get" style="margin-bottom: 20px; display: flex; gap: 10px;">
        <input type="text" id="search-input" name="q" value="<?= e($q) ?>" placeholder="Поиск..." style="padding: 8px; border: 1px solid #ccc; border-radius: 4px; flex-grow: 1;">
        <button type="submit" style="padding: 8px 16px; background-color: var(--color-accent); color: white; border: none; border-radius: 4px; cursor: pointer;">Найти</button>
      </form>

      <div id="posts-container">
        <?php if (empty($posts)): ?>
          <p>Записей не найдено.</p>
        <?php else: ?>
          <?php foreach ($posts as $post): ?>
            <article class="post" data-id="<?= $post['id'] ?>">
              <h3><?= e($post['title']) ?></h3>
              <p class="date">
                Опубликовано: <time datetime="<?= e($post['created_at']) ?>"><?= e($post['created_at']) ?></time> 
                • Автор: <strong><?= e($post['author_name']) ?></strong>
                • Категория: <span style="color: var(--color-accent);"><?= e($post['category_name']) ?></span>
              </p>
              <p><?= e($post['content']) ?></p>
              
              <div style="margin-top: 15px; display: flex; gap: 10px;">
                <button data-action="view" data-id="<?= $post['id'] ?>" class="read-more" style="border: none; cursor: pointer;">Читать</button>
                
                <?php if (currentUser()): ?>
                  <button data-action="edit" data-id="<?= $post['id'] ?>" class="read-more" style="background-color: #4a5568; border: none; cursor: pointer;">Изменить</button>
                  <button data-action="delete" data-id="<?= $post['id'] ?>" class="read-more" style="background-color: #e53e3e; border: none; cursor: pointer;">Удалить</button>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <?php if ($totalPages > 1): ?>
        <div class="pagination" style="margin-top: 20px; display: flex; gap: 5px; flex-wrap: wrap;">
          <?php if ($page > 1): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" style="padding: 8px 12px; border: 1px solid #ccc; text-decoration: none; color: black;">&laquo; Назад</a>
          <?php endif; ?>
          <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i == $page): ?>
              <span style="padding: 8px 12px; background: var(--color-accent); color: white;"><?= $i ?></span>
            <?php else: ?>
              <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" style="padding: 8px 12px; border: 1px solid #ccc; text-decoration: none; color: black;"><?= $i ?></a>
            <?php endif; ?>
          <?php endfor; ?>
          <?php if ($page < $totalPages): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" style="padding: 8px 12px; border: 1px solid #ccc; text-decoration: none; color: black;">Вперёд &raquo;</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </section>
  </main>

  <aside>
    <h2>Категории</h2>
    <ul>
      <?php foreach ($categories as $cat): ?>
        <li><a href="?category=<?= $cat['id'] ?>" <?= ($category == $cat['id']) ? 'style="font-weight: bold; color: var(--color-accent);"' : '' ?>><?= e($cat['name']) ?> (<?= $cat['cnt'] ?>)</a></li>
      <?php endforeach; ?>
    </ul>
    <h2 style="margin-top: 20px;">Последние комментарии</h2>
    <ul>
      <?php foreach (getRecentComments() as $c): ?>
        <li style="font-size: 0.9rem; margin-bottom: 10px; border-bottom: 1px solid #eee; padding-bottom: 5px;">
          <strong><?= e($c['username']) ?></strong> к записи «<?= e($c['title']) ?>»:<br>
          <em style="color: #666;"><?= e($c['content']) ?></em>
        </li>
      <?php endforeach; ?>
    </ul>
  </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>