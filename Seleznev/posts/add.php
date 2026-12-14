<?php
/**
 * posts/add.php — создание публикации.
 * Используем PDO, валидацию и PRG.
 */

require dirname(__DIR__) . '/includes/functions.php';
// Проверяем CSRF-токен перед обработкой POST
require_csrf();
// Для создания публикаций необходима роль автора или администратора
require_author();

$categories = getCategories();
$categoryIds = array_map('intval', array_column($categories, 'id'));

$errors = [];
$old = [
    'title' => '',
    'content' => '',
    'category_id' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titleInput = $_POST['title'] ?? '';
    $contentInput = $_POST['content'] ?? '';

    $old['title'] = is_string($titleInput)
        ? trim($titleInput)
        : '';

    $old['content'] = is_string($contentInput)
        ? trim($contentInput)
        : '';

    // Получаем выбранную категорию
    $categoryInput = $_POST['category_id'] ?? '';

    $old['category_id'] = is_scalar($categoryInput)
        ? (string) $categoryInput
        : '';

    // Проверяем заголовок
    $titleLength = mb_strlen($old['title'], 'UTF-8');

    if ($titleLength < 3 || $titleLength > 200) {
        $errors['title'] = 'Заголовок должен содержать от 3 до 200 символов.';
    }
    // Проверяем существование выбранной категории
    $categoryId = filter_var(
        $old['category_id'],
        FILTER_VALIDATE_INT
    );

    if (
        $categoryId === false ||
        !in_array($categoryId, $categoryIds, true)
    ) {
        $errors['category_id'] = 'Выберите существующую категорию.';
    }

    // Проверяем содержимое
    if (mb_strlen($old['content'], 'UTF-8') < 20) {
        $errors['content'] = 'Текст должен содержать минимум 20 символов.';
    }

    if (empty($errors)) {
        // Создаём уникальный адрес публикации
        $slug = generateUniqueSlug($old['title']);

        // Добавляем публикацию в базу
        $stmt = db()->prepare(
            'INSERT INTO posts (title, content, slug, category_id, user_id) VALUES (?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $old['title'],
            $old['content'],
            $slug,
            $categoryId,
            currentUserId()
        ]);

        $newId = (int) db()->lastInsertId();

        // PRG: перенаправляем после успешного добавления
        header('Location: view.php?id=' . $newId);
        exit;
    }
}

$pageTitle = 'Новая запись';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <section>
    <h2>Новая запись</h2>

    <form action="" method="post" novalidate>
        <?= csrf_field() ?>
      <div class="frm-row">
        <label for="title">Заголовок</label>
        <input type="text" id="title" name="title" maxlength="200" value="<?= e($old['title']) ?>">
        <?php if (isset($errors['title'])): ?>
          <p class="error"><?= e($errors['title']) ?></p>
        <?php endif; ?>
      </div>
      <div class="frm-row">
          <label for="category_id">Категория</label>

          <select id="category_id" name="category_id" required>
              <option value="">Выберите категорию</option>

              <?php foreach ($categories as $category): ?>
                  <option
                      value="<?= (int) $category['id'] ?>"
                      <?= $old['category_id'] === (string) $category['id']
                          ? 'selected'
                          : '' ?>
                  >
                      <?= e($category['name']) ?>
                  </option>
              <?php endforeach; ?>
          </select>

          <?php if (isset($errors['category_id'])): ?>
              <p class="error"><?= e($errors['category_id']) ?></p>
          <?php endif; ?>
      </div>

      <div class="frm-row">
        <label for="content">Текст записи</label>
        <textarea id="content" name="content" rows="8"><?= e($old['content']) ?></textarea>
        <?php if (isset($errors['content'])): ?>
          <p class="error"><?= e($errors['content']) ?></p>
        <?php endif; ?>
      </div>

      <button type="submit">Создать запись</button>
    </form>
  </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>