
<?php
session_start();

require dirname(__DIR__) . '/includes/functions.php';

$errors = [];
$old = [
    'title' => '',
    'category' => '',
    'content' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['title'] = trim($_POST['title'] ?? '');
    $old['category'] = $_POST['category'] ?? '';
    $old['content'] = trim($_POST['content'] ?? '');

    // Проверка заголовка
    if (mb_strlen($old['title']) < 3) {
        $errors['title'] = 'Заголовок должен содержать минимум 3 символа.';
    }

    // Проверка категории
    if (!in_array($old['category'], getCategories(), true)) {
        $errors['category'] = 'Выберите категорию из списка.';
    }

    // Проверка текста
    if (mb_strlen($old['content']) < 20) {
        $errors['content'] = 'Текст должен содержать минимум 20 символов.';
    }

    // Если ошибок нет — сохраняем запись
    if (empty($errors)) {
        $posts = $_SESSION['added_posts'] ?? [];

        $posts[] = [
            'id' => count(getPosts()) + count($posts) + 1,
            'title' => $old['title'],
            'content' => $old['content'],
            'category' => $old['category'],
            'date' => date('Y-m-d')
        ];

        $_SESSION['added_posts'] = $posts;

        // Post/Redirect/Get
        header('Location: ../index.php');
        exit;
    }
}

$pageTitle = 'Новая запись';
require dirname(__DIR__) . '/includes/header.php';
?>

<main class="layout">
    <section>
        <h2>Новая запись</h2>

        <?php if (!empty($errors)): ?>
            <div class="error">
                <p>Исправьте следующие ошибки:</p>
                <?php foreach ($errors as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="" method="post">
            <div class="frm-row">
                <label for="title">Заголовок</label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    value="<?= e($old['title']) ?>"
                >
            </div>

            <div class="frm-row">
                <label for="category">Категория</label>
                <select id="category" name="category">
                    <option value="">— выберите —</option>

                    <?php foreach (getCategories() as $category): ?>
                        <option
                            value="<?= e($category) ?>"
                            <?= $old['category'] === $category ? 'selected' : '' ?>
                        >
                            <?= e($category) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="frm-row">
                <label for="content">Текст записи</label>
                <textarea
                    id="content"
                    name="content"
                    rows="6"
                ><?= e($old['content']) ?></textarea>
            </div>

            <button type="submit">Опубликовать</button>
        </form>
    </section>
</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
