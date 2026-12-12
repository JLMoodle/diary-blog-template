<?php
require_once dirname(__DIR__) . '/includes/functions.php';

$title = '';
$content = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = (string)($_POST['title'] ?? '');
    $content = (string)($_POST['content'] ?? '');
    $errors = validatePostInput($title, $content);

    if (empty($errors)) {
        $newId = createPost($title, $content);
        header('Location: view.php?id=' . $newId);
        exit;
    }
}

$pageTitle = 'Новая запись';
require_once dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <h2>Новая запись</h2>
  <?php if (!empty($errors)): ?>
    <div class="errors">
      <ul>
        <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>
  <form method="post" action="add.php">
    <div>
      <label for="title">Заголовок</label><br>
      <input id="title" name="title" type="text" value="<?= e($title) ?>" required>
    </div>
    <div>
      <label for="content">Текст</label><br>
      <textarea id="content" name="content" rows="6" required><?= e($content) ?></textarea>
    </div>
    <button type="submit">Сохранить</button>
    <a href="index.php">Отмена</a>
  </form>
</main>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
