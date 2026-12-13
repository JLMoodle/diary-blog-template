<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

require_valid_csrf_or_403();

$userId = current_user_id();
if ($userId === null) {
    header('Location: ../users/login.php');
    exit;
}

$id = (int) ($_GET['id'] ?? 0);
$post = getPostWithMetaById($id);

if ($post === null) {
    http_response_code(404);
    $pageTitle = 'Запись не найдена';
    $basePath = '..';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <main class="container">
      <section class="card">
        <h2>Запись не найдена</h2>
        <div class="post-actions">
          <a href="../index.php">На главную</a>
        </div>
      </section>
    </main>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

if (!canModifyPost($post, $userId)) {
    http_response_code(403);
    $pageTitle = 'Доступ запрещён';
    $basePath = '..';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <main class="container">
      <section class="card">
        <h2>Доступ запрещён</h2>
        <p>Изменить запись может только её автор.</p>
        <div class="post-actions">
          <a href="view.php?id=<?= $id ?>">Назад к записи</a>
        </div>
      </section>
    </main>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$categories = getCategories();
$errors = [];
$title = (string) ($post['title'] ?? '');
$content = (string) ($post['content'] ?? '');
$categoryId = (int) ($post['category_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string) ($_POST['title'] ?? ''));
    $content = trim((string) ($_POST['content'] ?? ''));
    $categoryId = (int) ($_POST['category_id'] ?? 0);

    $errors = validatePostData($title, $content, $categoryId);

    if ($errors === []) {
        updatePost($id, $categoryId, $title, $content);
        header('Location: view.php?id=' . $id);
        exit;
    }
}

$pageTitle = 'Редактировать запись';
$basePath = '..';

require_once __DIR__ . '/../includes/header.php';
?>
<main class="container">
  <section class="card">
    <h2>Редактирование записи</h2>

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

      <div class="post-actions">
        <button type="submit">Сохранить</button>
        <a href="view.php?id=<?= $id ?>">Отмена</a>
      </div>
    </form>
  </section>
</main>
<?php
require_once __DIR__ . '/../includes/footer.php';
