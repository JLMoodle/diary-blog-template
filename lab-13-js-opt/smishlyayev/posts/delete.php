<?php
require __DIR__ . '/../includes/functions.php';
$post = postById();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyForm();
    query('DELETE FROM posts WHERE id=?', [$post['id']]);
    redirectTo('index.php');
}
page('Удалить запись');
?>
<main class="sheet"><h1>Удалить запись «<?= e($post['title']) ?>»?</h1>
<p>Запись и её комментарии будут удалены из дневника.</p><form method="post">
<input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
<a href="index.php">Отмена</a> <button class="danger">Удалить</button></form></main></body></html>
