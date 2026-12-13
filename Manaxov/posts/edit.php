<?php
/**
 * posts/edit.php?id=N — UPDATE (лаба 11).
 * GET: форма заполнена текущими значениями из БД.
 * POST: валидация, UPDATE ... WHERE id = ?, редирект на view.php.
 */

require dirname(__DIR__) . '/includes/functions.php';

$id   = (int) ($_GET['id'] ?? 0);      // (int): id[]=1 и «мусор» превращаются в 0 -> 404
$post = getPost($id);
if ($post === null) {
    notFound();
}
require_login();
if (!canModify($post['user_id'] === null ? null : (int) $post['user_id'])) {
    http_response_code(403);
    exit('Чужую запись менять нельзя.');
}

$errors = [];
$old    = [
    'title'    => $post['title'],
    'category' => $post['category'],
    'content'  => $post['content'],
    'status'   => $post['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $old['title']    = trim($_POST['title'] ?? '');
    $old['category'] = $_POST['category'] ?? '';
    $old['content']  = trim($_POST['content'] ?? '');
    $old['status']   = $_POST['status'] ?? '';

    $errors = validatePost($old);

    if (count($errors) === 0) {
        updatePost($id, $old['title'], $old['content'], $old['category'], $old['status']);
        setFlash('Запись «' . $old['title'] . '» обновлена.');
        header('Location: view.php?id=' . $id);
        exit;
    }
}

$pageTitle   = 'Редактирование';
$activePage  = 'posts';
$submitLabel = 'Сохранить изменения';
require dirname(__DIR__) . '/includes/header.php';
?>
  <div class="layout layout-single">
    <main>
      <section class="card">
        <h2>Редактирование записи</h2>
<?php require __DIR__ . '/_form.php'; ?>
      </section>
    </main>
  </div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
