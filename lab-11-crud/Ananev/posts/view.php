<?php
require __DIR__ . '/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
$stmt->execute([$id]);
$post = $stmt->fetch();

// Если записи нет — 404
if (!$post) {
    http_response_code(404);
    $pageTitle = '404 — Не найдено';
    require __DIR__ . '/../includes/header.php';
    echo '<div class="layout"><main><h2>404 — Запись не найдена</h2><p><a href="../index.php">Вернуться на главную</a></p></main></div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$pageTitle = $post['title'];
require __DIR__ . '/../includes/header.php';
?>

<div class="layout">
  <main>
    <section>
      <article class="post">
        <h2><?= e($post['title']) ?></h2>
        <p class="date">Опубликовано: <time datetime="<?= e($post['created_at']) ?>"><?= e($post['created_at']) ?></time> (<?= e($post['category']) ?>)</p>
        <p><?= nl2br(e($post['content'])) ?></p>
        
        <div style="margin-top: 20px;">
          <a href="edit.php?id=<?= $post['id'] ?>" class="read-more" style="background-color: #4a5568;">Редактировать</a>
          <a href="../index.php" class="read-more">Назад к списку</a>
        </div>
      </article>
    </section>
  </main>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>