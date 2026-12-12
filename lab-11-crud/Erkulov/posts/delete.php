<?php
require __DIR__ . '/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    $pageTitle = '404';
    require __DIR__ . '/../includes/header.php';
    echo '<main class="layout"><h2>404 — Запись не найдена</h2></main>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = db()->prepare('DELETE FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    header('Location: ../index.php'); // Исправлен путь (на уровень выше)
    exit;
}

$pageTitle = 'Удалить запись';
require __DIR__ . '/../includes/header.php';
?>
<main class="layout">
    <h2>Удалить запись?</h2>
    <p>Вы уверены, что хотите удалить запись: <strong><?= e($post['title']) ?></strong>?</p>
    <form action="" method="post">
        <input type="hidden" name="id" value="<?= $id ?>">
        <button type="submit">Да, удалить</button>
        <a href="../index.php">Отмена</a>
    </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>