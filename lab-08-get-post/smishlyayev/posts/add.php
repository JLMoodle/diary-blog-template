<?php
session_start();
require __DIR__ . '/../includes/functions.php';

$categories = ['Музыка', 'Фотоплёнка', 'Заметки'];
$title = inputText($_POST, 'title');
$content = inputText($_POST, 'content');
$category = inputText($_POST, 'category');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hasMinLength($title, 3)) {
        $errors[] = 'Введите заголовок длиной хотя бы 3 символа.';
    }
    if (!hasMinLength($content, 20)) {
        $errors[] = 'Введите текст длиной хотя бы 20 символов.';
    }
    if (!in_array($category, $categories, true)) {
        $errors[] = 'Выберите категорию из списка.';
    }
    if (!$errors) {
        $_SESSION['posts'] ??= [];
        array_unshift($_SESSION['posts'], [
            'id' => bin2hex(random_bytes(12)),
            'title' => $title,
            'content' => $content,
            'category' => $category,
            'date' => date('Y-m-d'),
            'continuation' => '',
            'author' => 'Макар Смышляев',
        ]);
        header('Location: ../index.php', true, 303);
        exit;
    }
}
$rootPrefix = '../';
$pageTitle = 'Новая запись';
require __DIR__ . '/../includes/header.php';
?>
<main class="composer editor">
    <h2>Новая запись</h2>
    <?php if ($errors): ?>
        <ul class="error" role="alert">
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <form action="" method="post" novalidate>
        <label for="title">Заголовок · от 3 символов</label>
        <input id="title" name="title" required value="<?= e($title) ?>">
        <label for="category">Категория</label>
        <select id="category" name="category" required>
            <option value="">Выберите категорию</option>
            <?php foreach ($categories as $option): ?>
                <option<?= $option === $category ? ' selected' : '' ?>><?= e($option) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="content">Текст записи · от 20 символов</label>
        <textarea id="content" name="content" rows="7" required><?= e($content) ?></textarea>
        <button>Сохранить запись</button>
    </form>
    <a href="../index.php">Вернуться к записям</a>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
