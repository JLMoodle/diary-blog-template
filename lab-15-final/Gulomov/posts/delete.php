<?php
require __DIR__ . '/../includes/functions.php';
requireLogin();
$post = postById();
requireOwner($post);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    query('DELETE FROM posts WHERE id=? AND user_id=?', [$post['id'], $_SESSION['user_id']]);
    redirectTo('index.php');
}
page('Удалить запись');
?>
<main class="sheet"><h1>Удалить запись «<?= e($post['title']) ?>»?</h1>
<p>Запись и её комментарии будут удалены из дневника.</p><form method="post">
<?php csrf_field(); ?>
<a href="index.php">Отмена</a> <button class="danger">Удалить</button></form></main></body></html>
