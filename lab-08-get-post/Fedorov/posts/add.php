<?php
declare(strict_types=1);

require __DIR__ . '/../includes/functions.php';

$pageTitle = 'Добавить запись';
$basePath = '..';
$categories = allowedCategories();

$errors = [];
$old = [
    'title' => '',
    'content' => '',
    'category' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['title'] = trim((string) ($_POST['title'] ?? ''));
    $old['content'] = trim((string) ($_POST['content'] ?? ''));
    $old['category'] = trim((string) ($_POST['category'] ?? ''));

    if (mb_strlen($old['title']) < 3) {
        $errors[] = 'Заголовок должен содержать минимум 3 символа.';
    }

    if (mb_strlen($old['content']) < 20) {
        $errors[] = 'Текст записи должен содержать минимум 20 символов.';
    }

    if (!array_key_exists($old['category'], $categories)) {
        $errors[] = 'Выберите категорию из допустимого списка.';
    }

    if ($errors === []) {
        addPost($old['title'], $old['content'], $old['category']);
        header('Location: ../index.php');
        exit;
    }
}

require __DIR__ . '/../includes/header.php';
?>
<main class="container layout">
  <section class="post">
    <h2>Новая запись</h2>

    <?php if ($errors !== []): ?>
      <div class="form-errors" role="alert">
        <ul>
          <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form action="" method="post" class="post-form">
      <div class="form-field">
        <label for="title">Заголовок</label>
        <input
          id="title"
          type="text"
          name="title"
          value="<?= e($old['title']) ?>"
        >
      </div>

      <div class="form-field">
        <label for="category">Категория</label>
        <select id="category" name="category">
          <option value="">-- Выберите категорию --</option>
          <?php foreach ($categories as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $old['category'] === $key ? 'selected' : '' ?>>
              <?= e($label) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-field">
        <label for="content">Текст записи</label>
        <textarea id="content" name="content" rows="5"><?= e($old['content']) ?></textarea>
      </div>

      <button type="submit">Сохранить</button>
    </form>
  </section>
</main>
<?php
require __DIR__ . '/../includes/footer.php';
