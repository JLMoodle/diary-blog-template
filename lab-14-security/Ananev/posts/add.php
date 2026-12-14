<?php
require __DIR__ . '/../includes/functions.php';

$errors = [];
$old = ['title' => '', 'content' => '', 'category' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF-защита
    if (!verify_csrf()) {
        http_response_code(403);
        die('CSRF-проверка не пройдена.');
    }

    $old['title'] = trim($_POST['title'] ?? '');
    $old['content'] = trim($_POST['content'] ?? '');
    $old['category'] = trim($_POST['category'] ?? '');

    if (mb_strlen($old['title']) < 3) $errors['title'] = 'Минимум 3 символа.';
    if (mb_strlen($old['content']) < 20) $errors['content'] = 'Минимум 20 символов.';
    if (empty($old['category'])) $errors['category'] = 'Выберите категорию.';

    if (empty($errors)) {
        $stmt = db()->prepare('SELECT id FROM categories WHERE name = ?');
        $stmt->execute([$old['category']]);
        $cat = $stmt->fetch();
        $categoryId = $cat ? $cat['id'] : null;

        // Берем автора из сессии (если вошли) или первого попавшегося
        $user = currentUser();
        $userId = $user ? $user['id'] : 1; 

        $slug = 'post-' . time();
        
        $stmt = db()->prepare('INSERT INTO posts (title, content, category, category_id, user_id, slug, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute([$old['title'], $old['content'], $old['category'], $categoryId, $userId, $slug, 'published']);
        
        $newId = db()->lastInsertId();
        header('Location: view.php?id=' . $newId);
        exit;
    }
}

$pageTitle = 'Добавить запись';
require __DIR__ . '/../includes/header.php';
$categories = getCategories();
?>

<div class="layout">
  <main>
    <section>
      <h2>Добавить запись</h2>
      <form action="add.php" method="post" novalidate>
        <?php csrf_field(); ?> <!-- СКРЫТЫЙ ТОКЕН CSRF -->
        
        <div class="form-group">
          <label>Заголовок:</label>
          <input type="text" name="title" value="<?= e($old['title']) ?>" class="<?= isset($errors['title']) ? 'input-error' : '' ?>">
          <?php if(isset($errors['title'])): ?><p class="error visible"><?= e($errors['title']) ?></p><?php endif; ?>
        </div>

        <div class="form-group">
          <label>Категория:</label>
          <select name="category" class="<?= isset($errors['category']) ? 'input-error' : '' ?>">
            <option value="">-- Выберите --</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= e($cat['name']) ?>" <?= $old['category'] === $cat['name'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if(isset($errors['category'])): ?><p class="error visible"><?= e($errors['category']) ?></p><?php endif; ?>
        </div>

        <div class="form-group">
          <label>Текст:</label>
          <textarea name="content" rows="5" class="<?= isset($errors['content']) ? 'input-error' : '' ?>"><?= e($old['content']) ?></textarea>
          <?php if(isset($errors['content'])): ?><p class="error visible"><?= e($errors['content']) ?></p><?php endif; ?>
        </div>

        <button type="submit">Опубликовать</button>
      </form>
    </section>
  </main>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>