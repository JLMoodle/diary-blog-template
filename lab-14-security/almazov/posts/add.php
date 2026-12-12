<?php
/**
 * posts/add.php — создание записи (Create). Нужен вход; автор записи — текущий пользователь. POST на саму себя, INSERT через prepare, затем PRG.
 */
require __DIR__ . '/../includes/functions.php';
require_csrf();                      // 1) любой POST без верного токена → 403
$user = requireLogin();              // 2) гостя отправляем на страницу входа

$categoryMap = getCategoryMap();
$errors      = [];
$old         = ['title' => '', 'category_id' => '', 'content' => '', 'status' => 'published'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old    = postInput($_POST);
    $errors = validatePostInput($old, $categoryMap);

    if ($errors === []) {
        $stmt = db()->prepare(
            'INSERT INTO posts (user_id, category_id, title, content, status) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([(int) $user['id'], (int) $old['category_id'], $old['title'], $old['content'], $old['status']]);

        redirect('posts/view.php?id=' . (int) db()->lastInsertId() . '&created=1');
    }
}

$pageTitle   = 'Новая запись';
$active      = 'add';
$submitLabel = 'Создать запись';
require __DIR__ . '/../includes/header.php';
?>
  <div class="layout">
    <main>
      <h2>Новая запись</h2>
      <?php require __DIR__ . '/../includes/post_form.php'; ?>
    </main>
    <aside>
      <h2>Подсказка</h2>
      <p>Заголовок — от 3 символов, текст — от 20. Черновики не видны на главной.</p>
    </aside>
  </div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
