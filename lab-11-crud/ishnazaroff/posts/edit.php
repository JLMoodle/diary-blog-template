<?php
require_once dirname(__DIR__) . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$post = getPostById($id);

if (!$post) {
    http_response_code(404);
    $pageTitle = '404 — Запись не найдена';
    require_once dirname(__DIR__) . '/includes/header.php';
    echo '<main class="layout"><h2>404</h2><p>Запись не найдена</p><p><a href="index.php">К списку записей</a></p></main>';
    require_once dirname(__DIR__) . '/includes/footer.php';
    exit;
}

$title = (string)($post['title'] ?? '');
$content = (string)($post['content'] ?? '');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = (string)($_POST['title'] ?? '');
    $content = (string)($_POST['content'] ?? '');
    $errors = validatePostInput($title, $content);

    if (empty($errors)) {
        updatePost($id, $title, $content);
        header('Location: view.php?id=' . $id);
        exit;
    }
}

$pageTitle = 'Редактировать запись';
require_once dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <h2>Редактировать запись</h2>
  <?php if (!empty($errors)): ?>
    <div class="errors">
      <ul>
        <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>
  <form method="post" action="edit.php?id=<?= $id ?>">
    <div>
      <label for="title">Заголовок</label><br>
      <input id="title" name="title" type="text" value="<?= e($title) ?>" required>
    </div>
    <div>
      <label for="content">Текст</label><br>
      <textarea id="content" name="content" rows="6" required><?= e($content) ?></textarea>
    </div>
    <button type="submit">Сохранить изменения</button>
    <a href="view.php?id=<?= $id ?>">Отмена</a>
  </form>
</main>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
