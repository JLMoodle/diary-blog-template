<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Главная';
$basePath = '';
$posts = getPosts();

require_once __DIR__ . '/includes/header.php';
?>
<main class="container layout">
  <section>
    <h2>Записи блога</h2>
    <?php if ($posts === []): ?>
      <article class="post">
        <p>Записей пока нет.</p>
      </article>
    <?php else: ?>
      <?php foreach ($posts as $post): ?>
        <?php $postId = (int) ($post['id'] ?? 0); ?>
        <article class="post">
          <h3><?= e((string) ($post['title'] ?? '')) ?></h3>
          <div class="post-meta">
            <time datetime="<?= e((string) ($post['created_at'] ?? '')) ?>">
              <?= e((string) ($post['created_at'] ?? '')) ?>
            </time>
          </div>
          <p><?= e((string) ($post['content'] ?? '')) ?></p>
          <div class="post-actions">
            <a href="posts/view.php?id=<?= $postId ?>">Читать</a>
            <a href="posts/edit.php?id=<?= $postId ?>">Изменить</a>
            <a href="posts/delete.php?id=<?= $postId ?>">Удалить</a>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</main>
<?php
require_once __DIR__ . '/includes/footer.php';
