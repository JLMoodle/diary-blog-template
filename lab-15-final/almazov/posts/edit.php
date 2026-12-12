<?php
/**
 * posts/edit.php?id=N — редактирование (Update).
 * Запись проверяется ДО разветвления по методу: и GET, и POST с неверным id дают 404,
 * и UPDATE для несуществующей записи не выполняется вообще.
 * Не опираемся на rowCount(): UPDATE теми же значениями возвращает 0 и для существующей записи.
 */
require __DIR__ . '/../includes/functions.php';
require_csrf();
$user = requireLogin();

$id   = parseId($_GET['id'] ?? null);
$post = $id > 0 ? findPost($id) : null;
if ($post === null) {
    abort404();
}
if (!canModify($user, $post)) {
    abort403();                      // чужая запись: нельзя ни открыть форму, ни отправить POST
}

$categoryMap = getCategoryMap();
$errors      = [];
$old         = [
    'title'       => $post['title'],
    'category_id' => (string) ($post['category_id'] ?? ''),
    'content'     => $post['content'],
    'status'      => $post['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old    = postInput($_POST);
    $errors = validatePostInput($old, $categoryMap);

    if ($errors === []) {
        $stmt = db()->prepare('UPDATE posts SET title = ?, category_id = ?, content = ?, status = ? WHERE id = ?');
        $stmt->execute([$old['title'], (int) $old['category_id'], $old['content'], $old['status'], $id]);

        redirect('posts/view.php?id=' . $id . '&updated=1');
    }
}

$pageTitle   = 'Редактирование: ' . $post['title'];
$active      = 'posts';
$submitLabel = 'Сохранить изменения';
require __DIR__ . '/../includes/header.php';
?>
  <div class="layout">
    <main>
      <h2>Редактирование записи</h2>
      <?php require __DIR__ . '/../includes/post_form.php'; ?>
    </main>
    <aside>
      <h2>Запись №<?= (int) $post['id'] ?></h2>
      <p><a href="<?= e(url('posts/view.php?id=' . $id)) ?>">Открыть запись</a></p>
    </aside>
  </div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
