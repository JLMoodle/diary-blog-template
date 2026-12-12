
<?php
require __DIR__ . '/../includes/functions.php';

require_csrf();
require_login();

$pageTitle = 'Новая запись';
$basePath = '../';

$categories = getCategories();

// Массив ошибок
$errors = [];

// Значения полей формы
$old = [
    'title' => '',
    'category' => '',
    'content' => ''
];

// Обработка POST-запроса
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $old['title'] = trim((string) ($_POST['title'] ?? ''));
    $old['category'] = (string) ($_POST['category'] ?? '');
    $old['content'] = trim((string) ($_POST['content'] ?? ''));

    // Проверка заголовка
    if (mb_strlen($old['title'], 'UTF-8') < 3) {
        $errors['title'] = 'Заголовок должен содержать минимум 3 символа.';
    } elseif (mb_strlen($old['title'], 'UTF-8') > 200) {
        $errors['title'] = 'Заголовок не должен превышать 200 символов.';
    }

    // Проверка категории
    if (!array_key_exists($old['category'], $categories)) {
        $errors['category'] = 'Выберите допустимую категорию.';
    }

    // Проверка текста
    if (mb_strlen($old['content'], 'UTF-8') < 20) {
        $errors['content'] = 'Текст должен содержать минимум 20 символов.';
    }

    // Если ошибок нет, добавляем запись
    if (empty($errors)) {

        $newPost = [
            'id' => time(),
            'title' => $old['title'],
            'category' => $old['category'],
            'content' => $old['content'],
            'date' => date('Y-m-d'),
            'author' => 'Yun'
        ];

        $newId = addPost($newPost);

        header('Location: view.php?id=' . $newId, true, 303);
        exit;
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="layout">
    <main>
        <section class="about-content">

            <h2>Новая запись</h2>

            <form method="post" action="" novalidate>

                <?php csrf_field(); ?>

                <div class="frm-row">
                    <label for="title">Заголовок</label>

                    <?php if (isset($errors['title'])): ?>
                        <p class="error">
                            <?= e($errors['title']) ?>
                        </p>
                    <?php endif; ?>

                    <input type="text"
                           id="title"
                           name="title"
                           placeholder="Введите заголовок"
                           value="<?= e($old['title']) ?>">
                </div>

                <div class="frm-row">
                    <label for="category">Категория</label>

                    <?php if (isset($errors['category'])): ?>
                        <p class="error">
                            <?= e($errors['category']) ?>
                        </p>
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
                        <p class="error">
                            <?= e($errors['content']) ?>
                        </p>
                    <?php endif; ?>

                    <textarea id="content"
                              name="content"
                              rows="7"
                              placeholder="Введите текст записи"><?= e($old['content']) ?></textarea>
                </div>

                <button type="submit">
                    Добавить запись
                </button>

            </form>

        </section>
    </main>

    <aside>
        <h2>Правила заполнения</h2>
        <p>Заголовок — минимум 3 символа.</p>
        <p>Текст — минимум 20 символов.</p>
        <p>Выбор категории обязателен.</p>
    </aside>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
