<?php
require dirname(__DIR__) . '/includes/functions.php';

$errors = [];
$title = '';
$content = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if (mb_strlen($title) < 3) {
        $errors[] = 'Заголовок должен быть не короче 3 символов.';
    }
    if (mb_strlen($content) < 20) {
        $errors[] = 'Текст должен быть не короче 20 символов.';
    }

    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO posts (title, content) VALUES (?, ?)');
        $stmt->execute([$title, $content]);
        $newId = (int) db()->lastInsertId();
        header('Location: view.php?id=' . $newId);
        exit;
    }
}

$pageTitle = 'Новая запись';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <h2>Новая запись</h2>

  <?php foreach ($errors as $error): ?>
    <p class="error"><?= e($error) ?></p>
  <?php endforeach; ?>

  <form method="post">
    <p>
      <label>Заголовок<br>
        <input type="text" name="title" value="<?= e($title) ?>">
      </label>
    </p>
    <p>
      <label>Текст<br>
        <textarea name="content" rows="8"><?= e($content) ?></textarea>
      </label>
    </p>
    <p><button type="submit">Сохранить</button></p>
  </form>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>