<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Главная';
$basePath = '';

$q = trim((string) ($_GET['q'] ?? ''));
$categorySlug = trim((string) ($_GET['category'] ?? ''));

$categories = getCategories();
$posts = getPublishedPosts($q, $categorySlug);

require_once __DIR__ . '/includes/header.php';
?>
<main class="container layout">
  <section class="post">
    <h2>Поиск и фильтр</h2>
    <form action="index.php" method="get" class="filter-form">
      <input
        type="text"
        name="q"
        placeholder="Поиск по заголовку или тексту..."
        value="<?= e($q) ?>"
      >
      <select name="category" aria-label="Категория">
        <option value="">Все категории</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= e((string) $cat['slug']) ?>" <?= $categorySlug === (string) $cat['slug'] ? 'selected' : '' ?>>
            <?= e((string) $cat['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit">Найти</button>
      <?php if ($q !== '' || $categorySlug !== ''): ?>
        <a href="index.php" class="reset-link">Сбросить</a>
      <?php endif; ?>
    </form>
  </section>

  <section>
    <h2>Опубликованные записи</h2>
    <?php if ($posts === []): ?>
      <article class="post">
        <p>Записей по выбранным условиям не найдено.</p>
      </article>
    <?php else: ?>
      <?php foreach ($posts as $post): ?>
        <article class="post">
          <h3><?= e((string) ($post['title'] ?? '')) ?></h3>
          <div class="post-meta">
            <time datetime="<?= e((string) ($post['created_at'] ?? '')) ?>">
              <?= e((string) ($post['created_at'] ?? '')) ?>
            </time>
            <span>Категория: <?= e((string) ($post['category_name'] ?? '')) ?></span>
            <span>Автор: <?= e((string) ($post['author_name'] ?? 'без автора')) ?></span>
          </div>
          <p><?= e((string) ($post['content'] ?? '')) ?></p>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</main>
<?php
require_once __DIR__ . '/includes/footer.php';
