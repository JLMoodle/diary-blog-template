<?php
/**
 * posts/add.php — CREATE: форма + INSERT (лаба 11).
 * POST на саму себя; при успехе — редирект на view.php (PRG).
 */

require dirname(__DIR__) . '/includes/functions.php';

require_login();

$errors = [];
$old    = ['title' => '', 'category' => '', 'content' => '', 'status' => 'published'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $old['title']    = trim($_POST['title'] ?? '');
    $old['category'] = $_POST['category'] ?? '';
    $old['content']  = trim($_POST['content'] ?? '');
    $old['status']   = $_POST['status'] ?? '';

    $errors = validatePost($old);

    if (count($errors) === 0) {
        $newId = addPost($old['title'], $old['content'], $old['category'], (int) currentUserId(), $old['status']);
        setFlash('Запись «' . $old['title'] . '» добавлена.');
        header('Location: view.php?id=' . $newId);   // PRG: после POST — GET
        exit;                                        // без exit скрипт пойдёт дальше
    }
}

$pageTitle    = 'Новая запись';
$activePage   = 'add';
$submitLabel  = 'Опубликовать';
require dirname(__DIR__) . '/includes/header.php';
?>
  <div class="layout layout-single">
    <main>
      <section class="card">
        <h2>Новая запись</h2>
<?php require __DIR__ . '/_form.php'; ?>
      </section>
    </main>
  </div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
