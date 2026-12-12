<?php
require dirname(__DIR__) . '/includes/functions.php';

require_login();

$pageTitle = 'Новая запись';

$errors = [];
$old = ['title' => '', 'content' => ''];

require_csrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['title'] = trim($_POST['title'] ?? '');
    $old['content'] = trim($_POST['content'] ?? '');

    if (mb_strlen($old['title']) < 3 || mb_strlen($old['title']) > 150) {
        $errors['title'] = 'Заголовок должен содержать от 3 до 150 символов';
    }

    if (mb_strlen($old['content']) < 20) {
        $errors['content'] = 'Текст — минимум 20 символов';
    }

    if (count($errors) === 0) {
        $stmt = db()->prepare(
            'INSERT INTO posts (title, content, user_id, status, category_id)
             VALUES (?, ?, ?, "published", (SELECT id FROM categories WHERE slug = ? LIMIT 1))'
        );

        $stmt->execute([
            $old['title'],
            $old['content'],
            currentUserId(),
            'study'
        ]);

        $newId = (int) db()->lastInsertId();

        header('Location: view.php?id=' . $newId);
        exit;
    }
}

require dirname(__DIR__) . '/includes/header.php';
?>

<main class="layout">
  <section>
    <h2>Новая запись</h2>

    <form action="" method="post" novalidate>
      <?= csrf_field(); ?>

      <div class="frm-row">
        <label for="title">Заголовок</label>
        <input type="text" id="title" name="title"
               value="<?= e($old['title']) ?>">

        <?php if (isset($errors['title'])): ?>
          <p class="error"><?= e($errors['title']) ?></p>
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
