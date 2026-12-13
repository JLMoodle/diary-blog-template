<?php
require __DIR__ . '/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT p.*, u.username AS author_name, c.name AS category_name FROM posts p LEFT JOIN users u ON u.id = p.user_id LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = ?');
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post || ($post['status'] !== 'published' && !isOwner($post))) {
    http_response_code(404);
    require __DIR__ . '/../includes/header.php';
    echo '<main class="layout"><h2>404 — Запись не найдена</h2></main>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$pageTitle = $post['title'];
require __DIR__ . '/../includes/header.php';
?>
<main class="layout">
    <article class="post">
        <h3><?= e($post['title']) ?></h3>
        <p class="meta">
            <time datetime="<?= e($post['created_at']) ?>"><?= e($post['created_at']) ?></time>
            · Автор: <?= e($post['author_name'] ?? 'Гость') ?>
            · Категория: <?= e($post['category_name'] ?? 'Без категории') ?>
        </p>
        <p><?= e($post['content']) ?></p>
        <div class="actions">
            <?php if (isOwner($post)): ?>
                <a href="edit.php?id=<?= $post['id'] ?>">Изменить</a>
                <a href="delete.php?id=<?= $post['id'] ?>">Удалить</a>
            <?php endif; ?>
            <a href="../index.php">Назад к списку</a>
        </div>
    </article>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>