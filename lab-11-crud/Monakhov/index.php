<?php
/**
 * index.php — главная с поиском и фильтром через GET (лаба 11).
 *
 * Параметры запроса: ?q=текст&category=slug.
 * Пользовательские значения выводятся ТОЛЬКО через e().
 */

require __DIR__ . '/includes/functions.php';

$pageTitle  = 'Главная';
$activePage = 'home';
require __DIR__ . '/includes/header.php';

$q        = trim($_GET['q'] ?? '');
$category = $_GET['category'] ?? '';
if (!array_key_exists($category, getCategories())) {
    $category = '';                      // неизвестная категория игнорируется
}

$posts = getPosts($q, $category);   // сортировка и фильтр — в SQL

?>
  <div class="layout">
    <main>
      <section class="posts">
        <h2>Последние записи</h2>

        <form action="index.php" method="get" class="search">
          <input type="text" name="q" value="<?= e($q) ?>" placeholder="Поиск по записям…" aria-label="Поиск">
          <?php if ($category !== ''): ?>
            <input type="hidden" name="category" value="<?= e($category) ?>">
          <?php endif; ?>
          <button type="submit">Поиск</button>
        </form>

        <?php if ($q !== '' || $category !== ''): ?>
          <p class="found">
            Найдено записей: <?= count($posts) ?>
            <?php if ($q !== ''): ?>по запросу «<?= e($q) ?>»<?php endif; ?>
            <?php if ($category !== ''): ?>в категории «<?= e(categoryLabel($category)) ?>»<?php endif; ?>
            — <a href="index.php">сбросить</a>
          </p>
        <?php endif; ?>

        <?php if (count($posts) === 0): ?>
          <p class="empty">Записей не найдено.</p>
        <?php endif; ?>

        <?php foreach ($posts as $post): ?>
          <article class="post">
            <h3><a href="posts/view.php?id=<?= (int) $post['id'] ?>"><?= e($post['title']) ?></a></h3>
            <time datetime="<?= e($post['date']) ?>"><?= e(formatDate($post['date'])) ?></time>
            <span class="tag"><?= e(categoryLabel($post['category'])) ?></span>
            <p><?= e($post['content']) ?></p>
            <p class="actions">
              <a href="posts/view.php?id=<?= (int) $post['id'] ?>">Читать</a>
              <a href="posts/edit.php?id=<?= (int) $post['id'] ?>">Изменить</a>
              <a class="danger" href="posts/delete.php?id=<?= (int) $post['id'] ?>">Удалить</a>
            </p>
          </article>
        <?php endforeach; ?>
      </section>
    </main>

    <aside>
      <h2>Категории</h2>
      <ul>
        <li><a href="index.php"<?= $category === '' ? ' class="active"' : '' ?>>Все записи</a></li>
        <?php foreach (getCategories() as $slug => $label): ?>
          <li>
            <a href="index.php?category=<?= e(urlencode($slug)) ?>"<?= $category === $slug ? ' class="active"' : '' ?>><?= e($label) ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
    </aside>
  </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
