<?php
/**
 * posts/edit.php — редактирование записи (UPDATE, лаба 11).
 * GET: форма предзаполнена данными из БД (или из $_POST после ошибки).
 * POST: UPDATE по id и редирект на view (PRG).
 * Запись ищется ДО разбора метода: неверный id даёт 404 и на GET, и на POST,
 * а UPDATE для несуществующей записи не выполняется вообще.
 */

require dirname(__DIR__) . '/includes/functions.php';

$id   = postIdFromQuery();
$post = $id > 0 ? getPost($id) : null;
if ($post === null) {
    abortNotFound();
}

requireLogin();
requireCanModify($post); // 403 для чужой записи — и для GET, и для POST

$pageTitle = 'Редактирование';

$categories = getCategories();
$errors = [];
$old = [
    'title'       => $post['title'],
    'content'     => $post['content'],
    'category_id' => (string) ($post['category_id'] ?? ''),
];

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
        $stmt = db()->prepare('UPDATE posts SET title = ?, content = ?, category_id = ? WHERE id = ?');
        $stmt->execute([$old['title'], $old['content'], $categoryId, $id]);

        header('Location: view.php?id=' . $id);
        exit;
    }
}
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <section>
    <h2>Редактирование записи</h2>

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

      <button type="submit">Сохранить</button>
    </form>
  </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>