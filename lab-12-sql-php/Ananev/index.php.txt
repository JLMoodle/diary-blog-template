<?php
require __DIR__ . '/includes/functions.php';
$pageTitle = 'Главная';
require __DIR__ . '/includes/header.php';

// Получаем параметры из GET
$q = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1)); // Защита от 0 и отрицательных

// Получаем данные
$posts = getPostsWithMeta($page, $q, $category);
$totalPosts = getTotalPostsCount($q, $category);
$totalPages = ceil($totalPosts / PER_PAGE);
$categories = getCategoryCounts();
?>

<div class="layout">
  <main>
    <section>
      <h2>Последние записи</h2>
      
      <!-- Форма поиска -->
      <form action="index.php" method="get" style="margin-bottom: 20px; display: flex; gap: 10px;">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Поиск..." style="padding: 8px; border: 1px solid #ccc; border-radius: 4px; flex-grow: 1;">
        <button type="submit" style="padding: 8px 16px; background-color: var(--color-accent); color: white; border: none; border-radius: 4px; cursor: pointer;">Найти</button>
      </form>

      <?php if (empty($posts)): ?>
        <p>Записей не найдено.</p>
      <?php else: ?>
        <?php foreach ($posts as $post): ?>
          <article class="post">
            <h3><?= e($post['title']) ?></h3>
            <p class="date">
              Опубликовано: <time datetime="<?= e($post['created_at']) ?>"><?= e($post['created_at']) ?></time> 
              • Автор: <strong><?= e($post['author_name']) ?></strong>
              • Категория: <span style="color: var(--color-accent);"><?= e($post['category_name']) ?></span>
            </p>
            <p><?= e($post['content']) ?></p>
            
            <div style="margin-top: 15px; display: flex; gap: 10px;">
              <a href="posts/view.php?id=<?= $post['id'] ?>" class="read-more">Читать</a>
              <a href="posts/edit.php?id=<?= $post['id'] ?>" class="read-more" style="background-color: #4a5568;">Изменить</a>
              <a href="posts/delete.php?id=<?= $post['id'] ?>" class="read-more" style="background-color: #e53e3e;">Удалить</a>
            </div>
          </article>
        <?php endforeach; ?>

        <!-- Пагинация -->
        <?php if ($totalPages > 1): ?>
          <div class="pagination" style="margin-top: 20px; display: flex; gap: 5px; flex-wrap: wrap;">
            <!-- Кнопка "Назад" -->
            <?php if ($page > 1): ?>
              <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" style="padding: 8px 12px; border: 1px solid #ccc; text-decoration: none; color: black;">&laquo; Назад</a>
            <?php endif; ?>

            <!-- Цифры страниц -->
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
              <?php if ($i == $page): ?>
                <span style="padding: 8px 12px; background: var(--color-accent); color: white;"><?= $i ?></span>
              <?php else: ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" style="padding: 8px 12px; border: 1px solid #ccc; text-decoration: none; color: black;"><?= $i ?></a>
              <?php endif; ?>
            <?php endfor; ?>

            <!-- Кнопка "Вперед" -->
            <?php if ($page < $totalPages): ?>
              <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" style="padding: 8px 12px; border: 1px solid #ccc; text-decoration: none; color: black;">Вперёд &raquo;</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </section>
  </main>

  <aside>
    <h2>Категории</h2>
    <ul>
      <?php foreach ($categories as $cat): ?>
        <li>
          <a href="?category=<?= $cat['id'] ?>" <?= ($category == $cat['id']) ? 'style="font-weight: bold; color: var(--color-accent);"' : '' ?>>
            <?= e($cat['name']) ?> (<?= $cat['cnt'] ?>)
          </a>
        </li>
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
      <?php if (empty(getRecentComments())): ?>
        <li style="color: #666;">Комментариев пока нет.</li>
      <?php endif; ?>
    </ul>
  </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>