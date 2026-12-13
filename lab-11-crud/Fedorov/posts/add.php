<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Добавить запись';
$basePath = '..';

$errors = [];
$old = [
    'title' => '',
    'content' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['title'] = trim((string) ($_POST['title'] ?? ''));
    $old['content'] = trim((string) ($_POST['content'] ?? ''));

    $errors = validatePostInput($old['title'], $old['content']);

    if ($errors === []) {
        $newId = createPost($old['title'], $old['content']);
        header('Location: view.php?id=' . $newId);
        exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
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
        <label for="content">Текст записи</label>
        <textarea id="content" name="content" rows="6"><?= e($old['content']) ?></textarea>
      </div>

      <button type="submit">Создать запись</button>
    </form>
  </section>
</main>
<?php
require_once __DIR__ . '/../includes/footer.php';
