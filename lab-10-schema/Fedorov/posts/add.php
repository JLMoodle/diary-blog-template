<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Добавить запись';
$basePath = '..';

$categories = getCategories();
$validCategoryIds = array_map(static fn(array $c): int => (int) $c['id'], $categories);

$errors = [];
$old = [
    'title' => '',
    'category_id' => '',
    'content' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['title'] = trim((string) ($_POST['title'] ?? ''));
    $old['category_id'] = trim((string) ($_POST['category_id'] ?? ''));
    $old['content'] = trim((string) ($_POST['content'] ?? ''));

    if (mb_strlen($old['title']) < 3) {
        $errors[] = 'Заголовок должен содержать минимум 3 символа.';
    }

    $categoryId = (int) $old['category_id'];
    if ($categoryId <= 0 || !in_array($categoryId, $validCategoryIds, true)) {
        $errors[] = 'Выберите категорию из списка.';
    }

    if (mb_strlen($old['content']) < 20) {
        $errors[] = 'Текст записи должен содержать минимум 20 символов.';
    }

    if ($errors === []) {
        createPublishedPost($categoryId, $old['title'], $old['content'], 1);
        header('Location: ../index.php');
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
        <label for="category_id">Категория</label>
        <select id="category_id" name="category_id">
          <option value="">-- Выберите категорию --</option>
          <?php foreach ($categories as $cat): ?>
            <?php $cid = (string) $cat['id']; ?>
            <option value="<?= e($cid) ?>" <?= $old['category_id'] === $cid ? 'selected' : '' ?>>
              <?= e((string) $cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-field">
        <label for="content">Текст записи</label>
        <textarea id="content" name="content" rows="5"><?= e($old['content']) ?></textarea>
      </div>

      <button type="submit">Опубликовать</button>
    </form>
  </section>
</main>
<?php
require_once __DIR__ . '/../includes/footer.php';
