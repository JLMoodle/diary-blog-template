<?php
declare(strict_types=1);

require __DIR__ . '/includes/functions.php';

$pageTitle = 'Главная';
$posts = getPosts();

require __DIR__ . '/includes/header.php';
?>
<main class="container layout">
  <section>
    <h2>Записи из базы данных</h2>
    <?php if ($posts === []): ?>
      <article class="post">
        <p>Записей пока нет.</p>
      </article>
    <?php else: ?>
      <?php foreach ($posts as $post): ?>
        <article class="post">
          <h3><?= e((string) ($post['title'] ?? '')) ?></h3>
          <div class="post-meta">
            <time datetime="<?= e((string) ($post['created_at'] ?? '')) ?>">
              <?= e((string) ($post['created_at'] ?? '')) ?>
            </time>
          </div>
          <p><?= e((string) ($post['content'] ?? '')) ?></p>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</main>
<?php
require __DIR__ . '/includes/footer.php';
