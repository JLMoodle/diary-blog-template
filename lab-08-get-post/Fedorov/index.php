<?php
declare(strict_types=1);

require __DIR__ . '/includes/functions.php';

$pageTitle = 'Главная';
$basePath = '';
$categories = allowedCategories();
$q = trim((string) ($_GET['q'] ?? ''));
$posts = getPosts();

if ($q !== '') {
    $posts = array_filter(
        $posts,
        static function (array $post) use ($q): bool {
            $title = (string) ($post['title'] ?? '');
            $content = (string) ($post['content'] ?? '');
            return mb_stripos($title, $q) !== false || mb_stripos($content, $q) !== false;
        }
    );
}

require __DIR__ . '/includes/header.php';
?>
<main class="container layout">
  <section class="post">
    <h2>Поиск записей</h2>
    <form action="index.php" method="get" class="search-form">
      <input
        type="text"
        name="q"
        placeholder="Введите запрос..."
        value="<?= e($_GET['q'] ?? '') ?>"
      >
      <button type="submit">Поиск</button>
      <?php if ($q !== ''): ?>
        <a href="index.php" class="reset-link">Сбросить</a>
      <?php endif; ?>
    </form>
  </section>

  <section>
    <h2>Записи<?php if ($q !== ''): ?> по запросу «<?= e($q) ?>»<?php endif; ?></h2>

    <?php if ($posts === []): ?>
      <article class="post">
        <p>Ничего не найдено.</p>
      </article>
    <?php else: ?>
      <?php foreach ($posts as $post): ?>
        <?php $categoryLabel = $categories[$post['category']] ?? $post['category']; ?>
        <article class="post">
          <h3><?= e($post['title']) ?></h3>
          <div class="post-meta">
            <time datetime="<?= e($post['date']) ?>"><?= e($post['date']) ?></time>
            <span class="post-category">Категория: <?= e($categoryLabel) ?></span>
          </div>
          <p><?= e($post['content']) ?></p>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</main>
<?php
require __DIR__ . '/includes/footer.php';
