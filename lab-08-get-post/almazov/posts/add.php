<?php
/**
 * posts/add.php — форма новой записи (лаба 8).
 * Форма отправляется методом POST на саму себя; обработка и вывод — в одном файле.
 * Все решения (валидация, редирект) принимаются ДО вывода HTML, поэтому header() работает.
 */
require __DIR__ . '/../includes/functions.php';

$errors = [];
$old    = ['title' => '', 'category' => '', 'content' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Приводим ввод к строкам: массив вместо строки (title[]=x) не должен ронять валидацию.
    $old = [
        'title'    => trim(is_string($_POST['title'] ?? null) ? $_POST['title'] : ''),
        'category' => is_string($_POST['category'] ?? null) ? $_POST['category'] : '',
        'content'  => trim(is_string($_POST['content'] ?? null) ? $_POST['content'] : ''),
    ];
    $errors = validatePost($old);

    if ($errors === []) {
        saveUserPost($old);
        // PRG: после успешного POST — редирект. Повторное обновление (F5) не создаст дубль.
        header('Location: ' . url('index.php?added=1'));
        exit;
    }
}

$pageTitle = 'Новая запись';
$active    = 'add';
require __DIR__ . '/../includes/header.php';
?>
  <div class="layout">
    <main>
      <h2>Новая запись</h2>

      <?php if ($errors): ?>
        <ul class="errors" role="alert">
          <?php foreach ($errors as $message): ?>
            <li><?= e($message) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <form class="post-form" action="" method="post" novalidate>
        <div class="field">
          <label for="title">Заголовок</label>
          <input type="text" id="title" name="title" value="<?= e($old['title']) ?>" class="<?= isset($errors['title']) ? 'error' : '' ?>">
        </div>
        <div class="field">
          <label for="category">Категория</label>
          <select id="category" name="category" class="<?= isset($errors['category']) ? 'error' : '' ?>">
            <option value="">— выберите —</option>
            <?php foreach (getCategories() as $slug => $name): ?>
              <option value="<?= e($slug) ?>"<?= $old['category'] === $slug ? ' selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="content">Текст</label>
          <textarea id="content" name="content" class="<?= isset($errors['content']) ? 'error' : '' ?>"><?= e($old['content']) ?></textarea>
        </div>
        <button type="submit">Сохранить</button>
      </form>
    </main>

    <aside>
      <h2>Подсказка</h2>
      <p>Заголовок — от 3 символов, текст — от 20. Категорию нужно выбрать из списка.</p>
    </aside>
  </div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
