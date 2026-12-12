<?php
require __DIR__ . '/../includes/functions.php';
$pageTitle = 'Просмотр записи';
require __DIR__ . '/../includes/header.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    echo '<main class="layout"><h2>404 — Запись не найдена</h2></main>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}
?>
<main class="layout">
    <article class="post">
        <h3><?= e($post['title']) ?></h3>
        <time datetime="<?= e($post['created_at']) ?>"><?= e($post['created_at']) ?></time>
        <p><?= e($post['content']) ?></p>
        <div class="actions">
            <a href="edit.php?id=<?= $post['id'] ?>">Изменить</a>
            <a href="delete.php?id=<?= $post['id'] ?>">Удалить</a>
            <a href="index.php">Назад к списку</a>
        </div>
    </article>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>