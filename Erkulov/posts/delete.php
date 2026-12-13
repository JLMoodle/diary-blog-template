<?php
require __DIR__ . '/../includes/functions.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../users/login.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    require __DIR__ . '/../includes/header.php';
    echo '<main class="layout"><h2>404 — Запись не найдена</h2></main>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

require_owner($post);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        http_response_code(403);
        echo 'CSRF-проверка не пройдена.';
        exit;
    }

    $stmt = db()->prepare('DELETE FROM posts WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, currentUserId()]);
    header('Location: ../index.php');
    exit;
}

$pageTitle = 'Удалить запись';
require __DIR__ . '/../includes/header.php';
?>
<main class="layout">
    <h2>Удалить запись?</h2>
    <p>Вы уверены, что хотите удалить запись: <strong><?= e($post['title']) ?></strong>?</p>
    <form action="" method="post">
        <?= csrf_field() ?>
        <button type="submit">Да, удалить</button>
        <a href="view.php?id=<?= $id ?>">Отмена</a>
    </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>