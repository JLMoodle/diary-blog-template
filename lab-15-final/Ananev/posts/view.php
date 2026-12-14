<?php
require __DIR__ . '/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$sql = "SELECT p.*, u.username AS author_name, c.name AS category_name 
        FROM posts p
        JOIN users u ON u.id = p.user_id
        JOIN categories c ON c.id = p.category_id
        WHERE p.id = ?";
$stmt = db()->prepare($sql);
$stmt->execute([$id]);
$post = $stmt->fetch();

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
        <p class="date">
          Опубликовано: <time datetime="<?= e($post['created_at']) ?>"><?= e($post['created_at']) ?></time> 
          • Автор: <strong><?= e($post['author_name']) ?></strong>
          • Категория: <span style="color: var(--color-accent);"><?= e($post['category_name']) ?></span>
        </p>
        <p><?= nl2br(e($post['content'])) ?></p>
        
        <div style="margin-top: 20px;">
          <?php if (currentUser()): ?>
            <a href="edit.php?id=<?= $post['id'] ?>" class="read-more" style="background-color: #4a5568;">Редактировать</a>
          <?php endif; ?>
          <a href="../index.php" class="read-more">Назад к списку</a>
        </div>
      </article>
    </section>
  </main>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
