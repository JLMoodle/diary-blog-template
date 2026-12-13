<?php
require dirname(__DIR__) . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$post = getPost($id);

if (!$post) {
    http_response_code(404);
    $pageTitle = 'Не найдено';
    require dirname(__DIR__) . '/includes/header.php';
    echo '<main class="layout"><p class="empty">Запись не найдена</p></main>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}

$errors = [];
$title = $post['title'];
$content = $post['content'];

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
        $stmt = db()->prepare('UPDATE posts SET title = ?, content = ? WHERE id = ?');
        $stmt->execute([$title, $content, $id]);
        header('Location: view.php?id=' . $id);
        exit;
    }
}

$pageTitle = 'Редактирование';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <h2>Редактирование записи</h2>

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
    <p>
      <button type="submit">Сохранить</button>
      <a href="view.php?id=<?= $id ?>">Отмена</a>
    </p>
  </form>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>