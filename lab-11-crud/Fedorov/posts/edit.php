<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$id = (int) ($_GET['id'] ?? 0);
$post = getPostById($id);

if ($post === null) {
    http_response_code(404);
    $pageTitle = 'Запись не найдена';
    $basePath = '..';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <main class="container layout">
      <section class="post">
        <h2>Запись не найдена</h2>
        <p>Невозможно отредактировать несуществующую запись.</p>
        <div class="post-actions">
          <a href="../index.php">На главную</a>
        </div>
      </section>
    </main>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$errors = [];
$formData = [
    'title' => (string) ($post['title'] ?? ''),
    'content' => (string) ($post['content'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['title'] = trim((string) ($_POST['title'] ?? ''));
    $formData['content'] = trim((string) ($_POST['content'] ?? ''));

    $errors = validatePostInput($formData['title'], $formData['content']);

    if ($errors === []) {
        updatePost($id, $formData['title'], $formData['content']);
        header('Location: view.php?id=' . $id);
        exit;
    }
}

$pageTitle = 'Редактировать запись';
$basePath = '..';

require_once __DIR__ . '/../includes/header.php';
?>
<main class="container layout">
  <section class="post">
    <h2>Редактирование записи #<?= $id ?></h2>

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
          value="<?= e($formData['title']) ?>"
        >
      </div>

      <div class="form-field">
        <label for="content">Текст записи</label>
        <textarea id="content" name="content" rows="6"><?= e($formData['content']) ?></textarea>
      </div>

      <div class="post-actions">
        <button type="submit">Сохранить изменения</button>
        <a href="view.php?id=<?= $id ?>">Отмена</a>
      </div>
    </form>
  </section>
</main>
<?php
require_once __DIR__ . '/../includes/footer.php';
