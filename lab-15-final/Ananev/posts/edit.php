<?php
require __DIR__ . '/../includes/functions.php';

// Проверка авторизации
$user = currentUser();
if (!$user) {
    header('Location: ../users/login.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    die('Запись не найдена');
}

// Проверка владельца
if ($post['user_id'] != $user['id']) {
    http_response_code(403);
    die('Вы не можете редактировать чужую запись');
}

$errors = [];
$old = ['title' => $post['title'], 'content' => $post['content'], 'category' => $post['category']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

        $stmt = db()->prepare('UPDATE posts SET title = ?, content = ?, category = ?, category_id = ? WHERE id = ?');
        $stmt->execute([$old['title'], $old['content'], $old['category'], $categoryId, $id]);
        
        header('Location: view.php?id=' . $id);
        exit;
    }
}

$pageTitle = 'Редактировать запись';
require __DIR__ . '/../includes/header.php';
$categories = getCategories();
?>

<div class="layout">
  <main>
    <section>
      <h2>Редактировать запись</h2>
      <form action="edit.php?id=<?= $id ?>" method="post" novalidate>
        <?php csrf_field(); ?>
        
        <div class="form-group">
          <label>Заголовок:</label>
          <input type="text" name="title" value="<?= e($old['title']) ?>" class="<?= isset($errors['title']) ? 'input-error' : '' ?>">
          <?php if(isset($errors['title'])): ?><p class="error visible"><?= e($errors['title']) ?></p><?php endif; ?>
        </div>

        <div class="form-group">
          <label>Категория:</label>
          <select name="category" class="<?= isset($errors['category']) ? 'input-error' : '' ?>">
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

        <button type="submit">Сохранить изменения</button>
      </form>
    </section>
  </main>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>