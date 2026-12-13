<?php
/**
 * index.php — главная страница (лаба 7): записи из PHP-массива выводятся циклом.
 */
require __DIR__ . '/includes/functions.php';

$pageTitle = 'Главная';
$active    = 'home';
$posts     = getPosts();

// Сортировка: новые сверху. usort работает с копией в переменной $posts.
usort($posts, fn (array $a, array $b): int => strcmp($b['date'], $a['date']));

// Сколько записей в каждой категории (для сайдбара).
$counts = array_count_values(array_column($posts, 'category'));

require __DIR__ . '/includes/header.php';
?>
  <div class="layout">
    <main>
      <section>
        <h2>Последние записи</h2>
        <?php foreach ($posts as $post): ?>
          <article class="post">
            <span class="badge"><?= e(getCategories()[$post['category']] ?? $post['category']) ?></span>
            <h3><?= e($post['title']) ?></h3>
            <time datetime="<?= e($post['date']) ?>"><?= e(formatDate($post['date'])) ?> · <?= e($post['author']) ?></time>
            <p><?= e($post['content']) ?></p>
          </article>
        <?php endforeach; ?>
      </section>
    </main>

    <aside>
      <h2>Категории</h2>
      <ul>
        <?php foreach (getCategories() as $slug => $name): ?>
          <li><a href="<?= e(url('index.php')) ?>" title="Фильтр появится в лабе 8"><?= e($name) ?> <span class="count"><?= (int) ($counts[$slug] ?? 0) ?></span></a></li>
        <?php endforeach; ?>
      </ul>
    </aside>
  </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
