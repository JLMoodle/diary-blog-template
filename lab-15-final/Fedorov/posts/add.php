<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

require_valid_csrf_or_403();

$userId = current_user_id();
if ($userId === null) {
    header('Location: ../users/login.php');
    exit;
}

$categories = getCategories();
$errors = [];
$title = '';
$content = '';
$categoryId = (int) ($categories[0]['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string) ($_POST['title'] ?? ''));
    $content = trim((string) ($_POST['content'] ?? ''));
    $categoryId = (int) ($_POST['category_id'] ?? 0);

    $errors = validatePostData($title, $content, $categoryId);

    if ($errors === []) {
        $newId = createPost($userId, $categoryId, $title, $content);
        header('Location: view.php?id=' . $newId);
        exit;
    }
}

$pageTitle = 'Добавить запись';
$basePath = '..';

require_once __DIR__ . '/../includes/header.php';
?>
<main class="container">
  <section class="card">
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
      <?php csrf_field(); ?>

      <div class="form-field">
        <label for="category_id">Категория</label>
        <select id="category_id" name="category_id">
          <?php foreach ($categories as $cat): ?>
            <?php $catId = (int) ($cat['id'] ?? 0); ?>
            <option value="<?= $catId ?>" <?= $catId === $categoryId ? 'selected' : '' ?>>
              <?= e((string) ($cat['name'] ?? '')) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-field">
        <label for="title">Заголовок</label>
        <input id="title" type="text" name="title" value="<?= e($title) ?>">
      </div>

      <div class="form-field">
        <label for="content">Текст записи</label>
        <textarea id="content" name="content" rows="6"><?= e($content) ?></textarea>
      </div>

      <button type="submit">Опубликовать</button>
    </form>
  </section>
</main>
<?php
require_once __DIR__ . '/../includes/footer.php';
