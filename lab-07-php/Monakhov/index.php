<?php
/**
 * index.php — главная страница (лаба 7).
 * Записи из PHP-массива выводятся циклом, каждый вывод экранирован e().
 */

require __DIR__ . '/includes/functions.php';

$pageTitle  = 'Главная';
$activePage = 'home';
require __DIR__ . '/includes/header.php';

$posts = sortByDateDesc(getPosts());
?>
  <div class="layout">
    <main>
      <section class="posts">
        <h2>Последние записи</h2>

        <?php if (count($posts) === 0): ?>
          <p class="empty">Записей пока нет.</p>
        <?php endif; ?>

        <?php foreach ($posts as $post): ?>
          <article class="post">
            <h3><?= e($post['title']) ?></h3>
            <time datetime="<?= e($post['date']) ?>"><?= e(formatDate($post['date'])) ?></time>
            <span class="tag"><?= e(categoryLabel($post['category'])) ?></span>
            <p><?= e($post['content']) ?></p>
          </article>
        <?php endforeach; ?>
      </section>
    </main>

    <aside>
      <h2>Категории</h2>
      <ul>
        <?php foreach (getCategories() as $slug => $label): ?>
          <li><a href="#"><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <!-- Ссылки заработают в лабе 8 (фильтр через GET) -->
    </aside>
  </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
