<?php
require __DIR__ . '/includes/functions.php';
$pageTitle = 'Главная';
require __DIR__ . '/includes/header.php';

// Получаем записи
$posts = getPosts();

// Обработка поиска (GET)
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $posts = array_filter($posts, function($post) use ($q) {
        // Ищем совпадение в заголовке
        return mb_stripos($post['title'], $q) !== false;
    });
}
?>

<div class="layout">
  <main>
    <section>
      <h2>Последние записи</h2>
      
      <!-- Форма поиска -->
      <form action="index.php" method="get" style="margin-bottom: 20px; display: flex; gap: 10px;">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Поиск по заголовку..." style="padding: 8px; border: 1px solid #ccc; border-radius: 4px; flex-grow: 1;">
        <button type="submit" style="padding: 8px 16px; background-color: var(--color-accent); color: white; border: none; border-radius: 4px; cursor: pointer;">Найти</button>
      </form>

      <?php if (empty($posts)): ?>
        <p>Записей не найдено.</p>
      <?php else: ?>
        <?php foreach ($posts as $post): ?>
          <article class="post">
            <h3><?= e($post['title']) ?></h3>
            <p class="date">
              Опубликовано: 
              <time datetime="<?= e($post['date']) ?>"><?= e($post['date']) ?></time> 
              • <?= e($post['author']) ?>
            </p>
            <p><?= e($post['content']) ?></p>
            <a href="#" class="read-more">Читать далее</a>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>

    </section>
  </main>

  <aside>
    <h2>Категории</h2>
    <ul>
      <?php foreach (getCategories() as $key => $name): ?>
        <li><a href="#"><?= e($name) ?></a></li>
      <?php endforeach; ?>
    </ul>
  </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>