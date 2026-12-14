<?php
/**
 * posts/edit.php — редактирование публикации.
 * GET — получение текущих данных.
 * POST — проверка и обновление.
 */

require dirname(__DIR__) . '/includes/functions.php';
// Проверка CSRF перед обработкой POST
require_csrf();
// Редактирование доступно только авторизованным пользователям
require_login();

$id = (int) ($_GET['id'] ?? 0);

// Сначала убеждаемся, что публикация существует
$post = getPost($id);

if ($post === null) {
    http_response_code(404);
    $pageTitle = 'Не найдено';

    require dirname(__DIR__) . '/includes/header.php';

    echo '<main class="layout">';
    echo '<section><h2>Запись не найдена</h2>';
    echo '<a href="index.php">К списку записей</a>';
    echo '</section></main>';

    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}
// Проверяем, имеет ли пользователь право редактировать эту публикацию
require_post_manager($post);
// Загружаем категории для выбора при редактировании
$categories = getCategories();
$categoryIds = array_map('intval', array_column($categories, 'id'));

$errors = [];

$old = [
    'title' => $post['title'],
    'content' => $post['content'],
    'category_id' => $post['category_id'] !== null
        ? (string) $post['category_id']
        : ''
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

    if (mb_strlen($old['content'], 'UTF-8') < 20) {
        $errors['content'] = 'Текст должен содержать минимум 20 символов.';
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

    if (empty($errors)) {

        // Если заголовок не изменился, сохраняем прежний slug.
        // Если изменился — создаём новый уникальный.
        $slug = ($old['title'] === $post['title'])
            ? $post['slug']
            : generateUniqueSlug($old['title'], $id);

        $stmt = db()->prepare(
            'UPDATE posts
            SET title = ?, content = ?, slug = ?, category_id = ?
            WHERE id = ?'
        );

        $stmt->execute([
            $old['title'],
            $old['content'],
            $slug,
            $categoryId,
            $id
        ]);

        header('Location: view.php?id=' . $id);
        exit;
    }
}

$pageTitle = 'Редактирование';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <section>
    <h2>Редактирование записи</h2>

    <form action="edit.php?id=<?= $id ?>" method="post" novalidate>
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

      <button type="submit">Сохранить</button>
    </form>
  </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>