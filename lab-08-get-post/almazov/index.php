<?php
/**
 * index.php — главная (лаба 8): поиск и фильтр через GET, сообщение после PRG-редиректа.
 */
require __DIR__ . '/includes/functions.php';

$pageTitle = 'Главная';
$active    = 'home';

// Явные $_GET, а не $_REQUEST; значения по умолчанию задаёт оператор ??.
$q        = trim((string) ($_GET['q'] ?? ''));
$category = (string) ($_GET['category'] ?? '');
if ($category !== '' && !array_key_exists($category, getCategories())) {
    $category = '';                       // неизвестная категория игнорируется
}

$allPosts = getPosts();
$posts    = filterPosts($allPosts, $q, $category);
$counts   = array_count_values(array_column($allPosts, 'category'));
$added    = isset($_GET['added']);

require __DIR__ . '/includes/header.php';
?>
  <div class="layout">
    <main>
      <section>
        <h2>Последние записи</h2>

        <?php if ($added): ?>
          <p class="flash ok" role="status">Запись добавлена.</p>
        <?php endif; ?>

        <form class="search-form" action="<?= e(url('index.php')) ?>" method="get">
          <input type="search" name="q" value="<?= e($q) ?>" placeholder="Поиск по записям…" aria-label="Поиск">
          <?php if ($category !== ''): ?>
            <input type="hidden" name="category" value="<?= e($category) ?>">
          <?php endif; ?>
          <button type="submit">Найти</button>
        </form>

        <?php if ($q !== '' || $category !== ''): ?>
          <p class="status-line">
            Найдено записей: <?= count($posts) ?>
            <?= $q !== '' ? '· запрос «' . e($q) . '»' : '' ?>
            <?= $category !== '' ? '· категория «' . e(getCategories()[$category]) . '»' : '' ?>
            · <a href="<?= e(url('index.php')) ?>">сбросить</a>
          </p>
        <?php endif; ?>

        <?php if (count($posts) === 0): ?>
          <p class="empty">Записей не найдено.</p>
        <?php endif; ?>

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
        <li><a href="<?= e(url('index.php')) ?>">Все записи <span class="count"><?= count($allPosts) ?></span></a></li>
        <?php foreach (getCategories() as $slug => $name): ?>
          <li><a href="<?= e(url('index.php?category=' . $slug)) ?>"><?= e($name) ?> <span class="count"><?= (int) ($counts[$slug] ?? 0) ?></span></a></li>
        <?php endforeach; ?>
      </ul>
    </aside>
  </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
