<?php
require __DIR__ . '/includes/functions.php';

$pageTitle = 'Главная';
$basePath = '';
require __DIR__ . '/includes/header.php';

$q = trim($_GET['q'] ?? '');
$posts = getPosts();
$categories = getCategories();

if ($q !== '') {
    $posts = array_filter($posts, static function (array $post) use ($q): bool {
        $inTitle = mb_stripos($post['title'] ?? '', $q, 0, 'UTF-8') !== false;
        $inContent = mb_stripos($post['content'] ?? '', $q, 0, 'UTF-8') !== false;
        return $inTitle || $inContent;
    });
}
?>
<main class="layout">
  <section class="search-box">
    <form action="index.php" method="get">
      <label for="search-q">Поиск по записям</label>
      <input id="search-q" type="text" name="q" value="<?= e($q) ?>" placeholder="Введите слово...">
      <button type="submit">Поиск</button>
    </form>
  </section>

  <?php if (empty($posts)): ?>
    <p>Записей не найдено.</p>
  <?php else: ?>
    <?php foreach ($posts as $post): ?>
      <article class="post">
        <h3><?= e($post['title']) ?></h3>
        <time datetime="<?= e($post['date']) ?>"><?= e($post['date']) ?></time>
        <p><?= e($categories[$post['category']] ?? $post['category']) ?></p>
        <p><?= e($post['content']) ?></p>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
