<?php
require __DIR__ . '/../includes/functions.php';

$errors = [];
$old = [
    'title' => '',
    'category' => '',
    'content' => '',
];
$categories = getCategories();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['title'] = trim($_POST['title'] ?? '');
    $old['category'] = trim($_POST['category'] ?? '');
    $old['content'] = trim($_POST['content'] ?? '');

    if (mb_strlen($old['title'], 'UTF-8') < 3) {
        $errors['title'] = 'Заголовок должен содержать минимум 3 символа.';
    }

    if (!array_key_exists($old['category'], $categories)) {
        $errors['category'] = 'Выберите категорию из списка.';
    }

    if (mb_strlen($old['content'], 'UTF-8') < 20) {
        $errors['content'] = 'Текст записи должен содержать минимум 20 символов.';
    }

    if (empty($errors)) {
        $posts = getPosts();
        $posts[] = [
            'id' => count($posts) + 1,
            'title' => $old['title'],
            'content' => $old['content'],
            'category' => $old['category'],
            'date' => date('Y-m-d'),
        ];

        header('Location: ../index.php');
        exit;
    }
}

$pageTitle = 'Добавить запись';
$basePath = '../';
require __DIR__ . '/../includes/header.php';
?>
<main class="layout">
  <section class="post-form-section">
    <h2>Новая запись</h2>

    <form action="" method="post">
      <div class="field">
        <?php if (!empty($errors['title'])): ?>
          <p class="error"><?= e($errors['title']) ?></p>
        <?php endif; ?>
        <label for="title">Заголовок</label>
        <input id="title" type="text" name="title" value="<?= e($old['title']) ?>">
      </div>

      <div class="field">
        <?php if (!empty($errors['category'])): ?>
          <p class="error"><?= e($errors['category']) ?></p>
        <?php endif; ?>
        <label for="category">Категория</label>
        <select id="category" name="category">
          <option value="">Выберите категорию</option>
          <?php foreach ($categories as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $old['category'] === $key ? 'selected' : '' ?>>
              <?= e($label) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <?php if (!empty($errors['content'])): ?>
          <p class="error"><?= e($errors['content']) ?></p>
        <?php endif; ?>
        <label for="content">Текст</label>
        <textarea id="content" name="content" rows="5"><?= e($old['content']) ?></textarea>
      </div>

      <button type="submit">Сохранить</button>
    </form>
  </section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
