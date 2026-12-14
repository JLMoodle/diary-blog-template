<?php
require __DIR__ . '/../includes/functions.php';

$errors = [];
$old = [
    'title' => '',
    'content' => '',
    'category' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['title'] = trim($_POST['title'] ?? '');
    $old['content'] = trim($_POST['content'] ?? '');
    $old['category'] = trim($_POST['category'] ?? '');

    if (mb_strlen($old['title']) < 3) {
        $errors['title'] = 'Заголовок должен содержать минимум 3 символа.';
    }
    if (mb_strlen($old['content']) < 20) {
        $errors['content'] = 'Текст записи должен содержать минимум 20 символов.';
    }

    $categories = getCategories();
    if ($old['category'] === '' || !array_key_exists($old['category'], $categories)) {
        $errors['category'] = 'Выберите корректную категорию.';
    }

    if (empty($errors)) {
        $newPost = [
            'id' => time(),
            'title' => $old['title'],
            'content' => $old['content'],
            'category' => $old['category'],
            'date' => date('Y-m-d'),
            'author' => 'Иван'
        ];

        if (!isset($_SESSION['user_posts'])) {
            $_SESSION['user_posts'] = [];
        }
        array_unshift($_SESSION['user_posts'], $newPost);

        header('Location: ../index.php');
        exit;
    }
}

$pageTitle = 'Добавить запись';
require __DIR__ . '/../includes/header.php';
?>

<div class="layout">
  <main>
    <section>
      <h2>Добавить новую запись</h2>

      <form action="add.php" method="post" novalidate>

        <div class="form-group">
          <label for="title">Заголовок (мин. 3 символа):</label>
          <input type="text" id="title" name="title" value="<?= e($old['title']) ?>" class="<?= isset($errors['title']) ? 'input-error' : '' ?>">
          <?php if (isset($errors['title'])): ?>
            <p class="error visible"><?= e($errors['title']) ?></p>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label for="category">Категория:</label>
          <select id="category" name="category" class="<?= isset($errors['category']) ? 'input-error' : '' ?>">
            <option value="">-- Выберите --</option>
            <?php foreach (getCategories() as $key => $name): ?>
              <option value="<?= e($key) ?>" <?= $old['category'] === $key ? 'selected' : '' ?>>
                <?= e($name) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($errors['category'])): ?>
            <p class="error visible"><?= e($errors['category']) ?></p>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label for="content">Текст записи (мин. 20 символов):</label>
          <textarea id="content" name="content" rows="4" class="<?= isset($errors['content']) ? 'input-error' : '' ?>"><?= e($old['content']) ?></textarea>
          <?php if (isset($errors['content'])): ?>
            <p class="error visible"><?= e($errors['content']) ?></p>
          <?php endif; ?>
        </div>

        <button type="submit">Опубликовать</button>
      </form>

    </section>
  </main>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>