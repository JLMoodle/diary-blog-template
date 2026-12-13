<?php
require dirname(__DIR__) . '/includes/functions.php';

require_login();

$errors = [];
$old = [
    'title'       => '',
    'category_id' => 0,
    'content'     => '',
];

$categories = [];
try {
    $catStmt = db()->query('SELECT id, name FROM categories ORDER BY name ASC');
    $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $categories = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        http_response_code(403);
        echo 'CSRF-проверка не пройдена.';
        exit;
    }

    $old['title']       = trim($_POST['title'] ?? '');
    $old['category_id'] = (int) ($_POST['category_id'] ?? 0);
    $old['content']     = trim($_POST['content'] ?? '');

    if (mb_strlen($old['title']) < 3) {
        $errors['title'] = 'Заголовок — минимум 3 символа';
    }

    if ($old['category_id'] <= 0) {
        $errors['category_id'] = 'Выберите категорию';
    } elseif ($categories !== []) {
        $validIds = array_map('intval', array_column($categories, 'id'));
        if (!in_array($old['category_id'], $validIds, true)) {
            $errors['category_id'] = 'Выбрана некорректная категория';
        }
    }

    if (mb_strlen($old['content']) < 20) {
        $errors['content'] = 'Текст — минимум 20 символов';
    }

    if (count($errors) === 0) {
        $stmt = db()->prepare(
            'INSERT INTO posts (title, category_id, content, user_id, status) VALUES (?, ?, ?, ?, "published")'
        );
        $stmt->execute([
            $old['title'],
            $old['category_id'],
            $old['content'],
            currentUserId(),
        ]);

        $newId = (int) db()->lastInsertId();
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
        <input type="text" id="title" name="title" value="<?= e($old['title']) ?>">
        <?php if (isset($errors['title'])): ?>
          <p class="error"><?= e($errors['title']) ?></p>
        <?php endif; ?>
      </div>

      <div class="frm-row">
        <label for="category_id">Категория</label>
        <select id="category_id" name="category_id">
          <option value="0">-- Выберите категорию --</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['id'] ?>" <?= $old['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
              <?= e($cat['name']) ?>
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

      <button type="submit">Опубликовать</button>
    </form>
  </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
