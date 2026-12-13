<?php

require_once __DIR__ . '/../includes/functions.php';

require_csrf();
require_login();

$pageTitle = 'Редактирование записи';
$basePath = '../';

$id = getPostId($_GET['id'] ?? 0);
$post = getPost($id);

// Проверяем существование записи
if (!$post) {
    http_response_code(404);
    exit('404 — Запись не найдена');
}

// Проверяем право на редактирование
requirePostEdit($post);

$categories = getCategories();
$errors = [];

// Заполняем форму текущими данными
$old = [
    'title' => $post['title'],
    'category' => $post['category'],
    'content' => $post['content']
];

// Обрабатываем POST-запрос
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $old = [
        'title' => formValue($_POST['title'] ?? ''),
        'category' => formValue($_POST['category'] ?? ''),
        'content' => formValue($_POST['content'] ?? '')
    ];

    $errors = validatePost($old);

    if (empty($errors)) {
        updatePost($id, $old);

        header('Location: view.php?id=' . $id, true, 303);
        exit;
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="layout">
    <main>
        <section class="about-content">

            <h2>Редактирование записи</h2>

            <form method="post" action="" novalidate>

                <?php csrf_field(); ?>

                <div class="frm-row">
                    <label for="title">Заголовок</label>

                    <?php if (isset($errors['title'])): ?>
                        <p class="error"><?= e($errors['title']) ?></p>
                    <?php endif; ?>

                    <input type="text"
                           id="title"
                           name="title"
                           value="<?= e($old['title']) ?>">
                </div>

                <div class="frm-row">
                    <label for="category">Категория</label>

                    <?php if (isset($errors['category'])): ?>
                        <p class="error"><?= e($errors['category']) ?></p>
                    <?php endif; ?>

                    <select id="category" name="category">

                        <option value="">Выберите категорию</option>

                        <?php foreach ($categories as $key => $name): ?>

                            <option value="<?= e($key) ?>"
                                <?= $old['category'] === $key ? 'selected' : '' ?>>

                                <?= e($name) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="frm-row">
                    <label for="content">Текст записи</label>

                    <?php if (isset($errors['content'])): ?>
                        <p class="error"><?= e($errors['content']) ?></p>
                    <?php endif; ?>

                    <textarea id="content"
                              name="content"
                              rows="7"><?= e($old['content']) ?></textarea>
                </div>

                <div class="post-actions">

                    <button type="submit">
                        Сохранить изменения
                    </button>

                    <a href="view.php?id=<?= e((string) $id) ?>">
                        Отмена
                    </a>

                </div>

            </form>

        </section>
    </main>

    <aside>
        <h2>Редактирование</h2>
        <p>Измените необходимые поля записи.</p>
        <p>Заголовок — от 3 до 200 символов.</p>
        <p>Текст — минимум 20 символов.</p>
    </aside>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
