<?php
declare(strict_types=1);

require __DIR__ . '/includes/functions.php';

$pageTitle = 'Главная';
$posts = getPosts();

require __DIR__ . '/includes/header.php';
?>
<main class="container layout">
  <section>
    <h2>Записи</h2>
    <?php foreach ($posts as $post): ?>
      <article class="post">
        <h3><?= e($post['title']) ?></h3>
        <div class="post-meta">
          <time datetime="<?= e($post['date']) ?>"><?= e($post['date']) ?></time>
          <span class="post-category">Категория: <?= e($post['category']) ?></span>
        </div>
        <p><?= e($post['content']) ?></p>
      </article>
    <?php endforeach; ?>
  </section>
</main>
<?php
require __DIR__ . '/includes/footer.php';
