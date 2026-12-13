<?php
require dirname(__DIR__) . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
}

$pageTitle = 'Новая запись';
require dirname(__DIR__) . '/includes/header.php';

$categories    = db()->query('SELECT id, name, slug FROM categories ORDER BY name')->fetchAll();
$defaultUserId = db()->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn();
$defaultUserId = $defaultUserId !== false ? (int) $defaultUserId : null;

$errors = [];
$old = [
    'title'       => '',
    'category_id' => '',
    'content'     => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['title']       = trim((string) ($_POST['title'] ?? ''));
    $old['category_id'] = trim((string) ($_POST['category_id'] ?? ''));
    $old['content']     = trim((string) ($_POST['content'] ?? ''));

    if (mb_strlen($old['title']) < 3) {
        $errors['title'] = 'Заголовок — минимум 3 символа';
    }

    $categoryId = null;
    if ($old['category_id'] !== '') {
        $stmtCat = db()->prepare('SELECT id FROM categories WHERE id = ?');
        $stmtCat->execute([(int) $old['category_id']]);
        $foundCatId = $stmtCat->fetchColumn();
        if ($foundCatId !== false) {
            $categoryId = (int) $foundCatId;
        } else {
            $errors['category_id'] = 'Выберите корректную категорию';
        }
    }

    if (mb_strlen($old['content']) < 20) {
        $errors['content'] = 'Текст — минимум 20 символов';
    }

    if (count($errors) === 0) {
        $stmt = db()->prepare(
            'INSERT INTO posts (title, content, status, user_id, category_id) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $old['title'],
            $old['content'],
            'published',
            $defaultUserId,
            $categoryId,
        ]);

        $newId = (int) db()->lastInsertId();
        header('Location: view.php?id=' . $newId);
        exit;
    }
}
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
          <option value="">Без категории</option>
          <?php foreach ($categories as $cat): ?>
            <option
              value="<?= (int) $cat['id'] ?>"
              <?= (string) $cat['id'] === $old['category_id'] ? 'selected' : '' ?>
            >
              <?= e((string) $cat['name']) ?>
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