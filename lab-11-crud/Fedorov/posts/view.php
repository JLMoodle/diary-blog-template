<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$id = (int) ($_GET['id'] ?? 0);
$post = getPostById($id);

if ($post === null) {
    http_response_code(404);
    $pageTitle = 'Запись не найдена';
    $basePath = '..';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <main class="container layout">
      <section class="post">
        <h2>Запись не найдена</h2>
        <p>Запрошенная запись отсутствует или была удалена.</p>
        <div class="post-actions">
          <a href="../index.php">На главную</a>
        </div>
      </section>
    </main>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$pageTitle = (string) ($post['title'] ?? 'Просмотр записи');
$basePath = '..';

require_once __DIR__ . '/../includes/header.php';
?>
<main class="container layout">
  <article class="post">
    <h2><?= e((string) ($post['title'] ?? '')) ?></h2>
    <div class="post-meta">
      <time datetime="<?= e((string) ($post['created_at'] ?? '')) ?>">
        <?= e((string) ($post['created_at'] ?? '')) ?>
      </time>
    </div>
    <p><?= e((string) ($post['content'] ?? '')) ?></p>
    <div class="post-actions">
      <a href="edit.php?id=<?= (int) $post['id'] ?>">Изменить</a>
      <a href="delete.php?id=<?= (int) $post['id'] ?>">Удалить</a>
      <a href="../index.php">Назад к списку</a>
    </div>
  </article>
</main>
<?php
require_once __DIR__ . '/../includes/footer.php';
