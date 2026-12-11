<?php
/**
 * posts/add.php — форма добавления записи (лаба 8).
 * Форма отправляется методом POST «на саму себя» (action=""),
 * обработка и вывод — в одном файле. После успеха — редирект (PRG),
 * чтобы повторное обновление (F5) не создавало дубликат.
 */

require dirname(__DIR__) . '/includes/functions.php';
session_start();

$errors = [];
$old    = ['title' => '', 'category' => '', 'content' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['title']    = trim($_POST['title'] ?? '');
    $old['category'] = $_POST['category'] ?? '';
    $old['content']  = trim($_POST['content'] ?? '');

    // Серверная валидация
    if (mb_strlen($old['title']) < 3) {
        $errors['title'] = 'Заголовок — минимум 3 символа';
    }
    if (!array_key_exists($old['category'], getCategories())) {   // белый список
        $errors['category'] = 'Выберите категорию из списка';
    }
    if (mb_strlen($old['content']) < 20) {
        $errors['content'] = 'Текст — минимум 20 символов';
    }

    if (count($errors) === 0) {
        addUserPost([
            'title'    => $old['title'],
            'content'  => $old['content'],
            'category' => $old['category'],
            'date'     => date('Y-m-d'),
        ]);
        $_SESSION['flash'] = 'Запись «' . $old['title'] . '» добавлена.';
        header('Location: ../index.php');   // PRG: после POST — GET
        exit;                               // дальше скрипт выполнять нельзя
    }
}

$pageTitle  = 'Новая запись';
$activePage = 'add';
require dirname(__DIR__) . '/includes/header.php';
?>
  <div class="layout layout-single">
    <main>
      <section class="card">
        <h2>Новая запись</h2>

        <?php if (count($errors) > 0): ?>
          <div class="status is-error" role="alert">
            Запись не сохранена, исправьте ошибки:
            <ul>
              <?php foreach ($errors as $message): ?>
                <li><?= e($message) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form action="" method="post" novalidate id="add-post">
          <div class="frm-row">
            <label for="title">Заголовок</label>
            <input type="text" id="title" name="title" value="<?= e($old['title']) ?>"<?= isset($errors['title']) ? ' class="invalid"' : '' ?>>
            <?php if (isset($errors['title'])): ?>
              <p class="error"><?= e($errors['title']) ?></p>
            <?php endif; ?>
          </div>

          <div class="frm-row">
            <label for="category">Категория</label>
            <select id="category" name="category"<?= isset($errors['category']) ? ' class="invalid"' : '' ?>>
              <option value="">— выберите категорию —</option>
              <?php foreach (getCategories() as $slug => $label): ?>
                <option value="<?= e($slug) ?>"<?= $old['category'] === $slug ? ' selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if (isset($errors['category'])): ?>
              <p class="error"><?= e($errors['category']) ?></p>
            <?php endif; ?>
          </div>

          <div class="frm-row">
            <label for="content">Текст записи</label>
            <textarea id="content" name="content" rows="6"<?= isset($errors['content']) ? ' class="invalid"' : '' ?>><?= e($old['content']) ?></textarea>
            <?php if (isset($errors['content'])): ?>
              <p class="error"><?= e($errors['content']) ?></p>
            <?php endif; ?>
          </div>

          <button type="submit">Опубликовать</button>
        </form>
      </section>
    </main>
  </div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
