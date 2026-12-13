<?php
require __DIR__ . '/../includes/functions.php';
$post = postById();
page($post['title']);
?>
<main class="sheet"><small><?= e($post['author_name'] ?? 'Без автора') ?> · <?= e($post['category_name'] ?? 'Без категории') ?> · </small><time><?= e(substr($post['created_at'],0,10)) ?></time>
<h1><?= e($post['title']) ?></h1><p class="prose"><?= e($post['content']) ?></p>
<?php if ($post['continuation']): ?><details><summary>Продолжение записи</summary><p class="prose"><?= e($post['continuation']) ?></p></details><?php endif; ?>
<nav><?php if (ownsPost($post)): ?><a href="edit.php?id=<?= e($post['id']) ?>">Изменить</a> · <a href="delete.php?id=<?= e($post['id']) ?>">Удалить</a> · <?php endif; ?> <a href="index.php">На рабочий стол</a></nav></main></body></html>
