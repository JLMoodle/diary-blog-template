<?php
/**
 * posts/add.php — создание записи (INSERT, лабы 11–12: категория и автор).
 * PRG: после успешного INSERT — редирект на view, чтобы F5 не плодил дубли.
 */

require dirname(__DIR__) . '/includes/functions.php';

$user = requireLogin(); // добавлять записи могут только вошедшие

$categories = getCategories();
$errors = [];
$old = ['title' => '', 'content' => '', 'category_id' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $old['title']   = trim($_POST['title'] ?? '');
    $old['content'] = trim($_POST['content'] ?? '');
    $old['category_id'] = trim((string) ($_POST['category_id'] ?? ''));
    $categoryId = parseCategoryId($old['category_id'], $categories);

    if (mb_strlen($old['title']) < 3) {
        $errors['title'] = 'Заголовок — минимум 3 символа';
    }
    if (mb_strlen($old['content']) < 20) {
        $errors['content'] = 'Текст — минимум 20 символов';
    }

    if ($categoryId === false) {
        $errors['category_id'] = 'Выберите категорию из списка';
    }

    if (count($errors) === 0) {
        // Значения подставляются только параметрами — без SQL-инъекций.
        $stmt = db()->prepare(
            'INSERT INTO posts (title, content, user_id, category_id) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$old['title'], $old['content'], (int) $user['id'], $categoryId]);

        $newId = (int) db()->lastInsertId();
        header('Location: view.php?id=' . $newId);
        exit;
    }
}
?>
<?php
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
          <option value="">Без категории</option>
          <?php foreach ($categories as $category): ?>
            <option value="<?= (int) $category['id'] ?>"<?= (string) $category['id'] === $old['category_id'] ? ' selected' : '' ?>>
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

      <button type="submit">Опубликовать</button>
    </form>
  </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>