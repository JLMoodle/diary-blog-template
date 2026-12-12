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

$errors = [];
$old = ['title' => $post['title'], 'content' => $post['content']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        http_response_code(403);
        echo 'CSRF-проверка не пройдена.';
        exit;
    }

    $old['title'] = trim($_POST['title'] ?? '');
    $old['content'] = trim($_POST['content'] ?? '');

    if (mb_strlen($old['title']) < 3) $errors['title'] = 'Заголовок — минимум 3 символа';
    if (mb_strlen($old['content']) < 20) $errors['content'] = 'Текст — минимум 20 символов';

    if (empty($errors)) {
        $stmt = db()->prepare('UPDATE posts SET title = ?, content = ? WHERE id = ?');
        $stmt->execute([$old['title'], $old['content'], $id]);
        header('Location: view.php?id=' . $id);
        exit;
    }
}

$pageTitle = 'Редактировать запись';
require __DIR__ . '/../includes/header.php';
?>
<main class="layout">
    <h2>Редактировать запись</h2>
    <form action="" method="post">
        <?= csrf_field() ?>
        <div class="frm-row">
            <label for="title">Заголовок</label>
            <input type="text" id="title" name="title" value="<?= e($old['title']) ?>">
            <?php if (isset($errors['title'])): ?><p class="error"><?= e($errors['title']) ?></p><?php endif; ?>
        </div>
        <div class="frm-row">
            <label for="content">Текст</label>
            <textarea id="content" name="content" rows="6"><?= e($old['content']) ?></textarea>
            <?php if (isset($errors['content'])): ?><p class="error"><?= e($errors['content']) ?></p><?php endif; ?>
        </div>
        <button type="submit">Сохранить</button>
    </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>