<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$id = (int) ($_GET['id'] ?? 0);
$post = getPostWithMetaById($id);

if ($post === null || (string) ($post['status'] ?? '') !== 'published') {
    http_response_code(404);
    $pageTitle = 'Запись не найдена';
    $basePath = '..';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <main class="container">
      <section class="card">
        <h2>Запись не найдена</h2>
        <p>Запрошенная запись отсутствует.</p>
        <div class="post-actions">
          <a href="../index.php">На главную</a>
        </div>
      </section>
    </main>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$pageTitle = (string) ($post['title'] ?? 'Запись');
$basePath = '..';
$currentUserId = current_user_id();

require_once __DIR__ . '/../includes/header.php';
?>
<main class="container">
  <article class="card">
    <h2><?= e((string) ($post['title'] ?? '')) ?></h2>
    <div class="post-meta">
      <span>Автор: <?= e((string) ($post['author_name'] ?? '')) ?></span>
      <span>Категория: <?= e((string) ($post['category_name'] ?? '')) ?></span>
      <time datetime="<?= e((string) ($post['created_at'] ?? '')) ?>">
        <?= e((string) ($post['created_at'] ?? '')) ?>
      </time>
    </div>
    <p><?= e((string) ($post['content'] ?? '')) ?></p>
    <div class="post-actions">
      <?php if (canModifyPost($post, $currentUserId)): ?>
        <a href="edit.php?id=<?= (int) $post['id'] ?>">Изменить</a>
        <a href="delete.php?id=<?= (int) $post['id'] ?>">Удалить</a>
      <?php endif; ?>
      <a href="../index.php">Назад к списку</a>
    </div>
  </article>
</main>
<?php
require_once __DIR__ . '/../includes/footer.php';
