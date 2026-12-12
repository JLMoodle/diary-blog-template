<?php
require __DIR__ . '/../includes/functions.php';

$errors = [];
$old = ['title' => '', 'content' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['title'] = trim($_POST['title'] ?? '');
    $old['content'] = trim($_POST['content'] ?? '');

    if (mb_strlen($old['title']) < 3) $errors['title'] = 'Заголовок — минимум 3 символа';
    if (mb_strlen($old['content']) < 20) $errors['content'] = 'Текст — минимум 20 символов';

    if (empty($errors)) {
        $stmt = db()->prepare('INSERT INTO posts (title, content, status) VALUES (?, ?, ?)');
        $stmt->execute([$old['title'], $old['content'], 'published']);
        $newId = db()->lastInsertId();
        header('Location: view.php?id=' . $newId);
        exit;
    }
}

// Только теперь, когда вся логика позади, подключаем шапку
$pageTitle = 'Добавить запись';
require __DIR__ . '/../includes/header.php';
?>
<main class="layout">
    <h2>Добавить запись</h2>
    <form action="" method="post">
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
        <button type="submit">Опубликовать</button>
    </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>