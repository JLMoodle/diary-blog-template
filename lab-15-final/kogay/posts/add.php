<?php
/**
 * posts/add.php — создание записи.
 * POST обрабатывается до подключения HTML-шапки.
 */

require dirname(__DIR__) . '/includes/functions.php';

require_login();

$errors = [];
$old = [
    'title' => '',
    'content' => '',
    'category_id' => ''
];

// Получаем список категорий для формы.
$categories = db()->query(
    'SELECT id, name FROM categories ORDER BY name'
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $old['title'] = trim($_POST['title'] ?? '');
    $old['content'] = trim($_POST['content'] ?? '');

    $categoryRaw = $_POST['category_id'] ?? '';
    $old['category_id'] = is_scalar($categoryRaw)
        ? (string) $categoryRaw
        : '';

    // Проверяем заголовок.
    if (mb_strlen($old['title']) < 3) {
        $errors['title'] = 'Заголовок должен содержать минимум 3 символа.';
    }

    // Проверяем текст записи.
    if (mb_strlen($old['content']) < 20) {
        $errors['content'] = 'Текст должен содержать минимум 20 символов.';
    }

    // Проверяем идентификатор категории.
    $categoryId = is_scalar($categoryRaw)
        ? filter_var((string) $categoryRaw, FILTER_VALIDATE_INT)
        : false;

    if ($categoryId === false || $categoryId <= 0) {
        $errors['category_id'] = 'Выберите категорию.';
    } else {
        $checkCategory = db()->prepare(
            'SELECT id FROM categories WHERE id = ?'
        );
        $checkCategory->execute([$categoryId]);

        if (!$checkCategory->fetch()) {
            $errors['category_id'] = 'Выбранная категория не существует.';
        }
    }

    // Сохраняем запись только при отсутствии ошибок.
    if (count($errors) === 0) {
        // Генерируем уникальный slug для записи.
        $slug = 'post-' . date('YmdHis') . '-' . bin2hex(random_bytes(4));

        $stmt = db()->prepare(
            'INSERT INTO posts
                (title, content, user_id, category_id, status, slug)
             VALUES (?, ?, ?, ?, "published", ?)'
        );

        $stmt->execute([
            $old['title'],
            $old['content'],
            currentUserId(),
            $categoryId,
            $slug
        ]);

        $newId = (int) db()->lastInsertId();

        // Перенаправляем после успешного создания записи.
        header('Location: view.php?id=' . $newId, true, 303);
        exit;
    }
}

// HTML подключается только после обработки POST.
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
        <input
          type="text"
          id="title"
          name="title"
          value="<?= e($old['title']) ?>"
        >
        <?php if (isset($errors['title'])): ?>
          <p class="error"><?= e($errors['title']) ?></p>
        <?php endif; ?>
      </div>

      <div class="frm-row">
        <label for="content">Текст записи</label>
        <textarea
          id="content"
          name="content"
          rows="8"
        ><?= e($old['content']) ?></textarea>
        <?php if (isset($errors['content'])): ?>
          <p class="error"><?= e($errors['content']) ?></p>
        <?php endif; ?>
      </div>

      <div class="frm-row">
        <label for="category_id">Категория</label>
        <select id="category_id" name="category_id">
          <option value="">Выберите категорию</option>

          <?php foreach ($categories as $category): ?>
            <option
              value="<?= (int) $category['id'] ?>"
              <?= (string) $old['category_id'] === (string) $category['id'] ? 'selected' : '' ?>
            >
              <?= e($category['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <?php if (isset($errors['category_id'])): ?>
          <p class="error"><?= e($errors['category_id']) ?></p>
        <?php endif; ?>
      </div>

      <button type="submit">Опубликовать</button>
    </form>
  </section>
</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
