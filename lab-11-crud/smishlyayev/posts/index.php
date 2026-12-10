<?php
require __DIR__ . '/../includes/functions.php';
$choices = categories();
$q = field($_GET, 'q');
$category = field($_GET,'category');
$sql = 'SELECT * FROM posts';
$where = [];
$args = [];
if ($q !== '') {
    $where[] = "LOCATE(?, CONCAT_WS(' ',title,content,continuation)) > 0";
    $args[] = $q;
}
if ($category !== '') { $where[] = 'category_id=?'; $args[] = $category; }
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$posts = query($sql . ' ORDER BY created_at DESC, id DESC', $args)->fetchAll();
page('Рабочий стол');
?>
<details class="search"><summary>⌕　Поиск по дневнику</summary><form method="get">
<input type="search" aria-label="Поиск записей" name="q" value="<?= e($q) ?>" placeholder="Название или текст">
<fieldset><legend>Категории</legend><label><input type="radio" name="category" value="" <?= $category===''?'checked':'' ?>>Все</label>
<?php foreach ($choices as $id=>$choice): ?><label><input type="radio" name="category" value="<?= e($id) ?>" <?= $category===(string)$id?'checked':'' ?>><?= e($choice['name']) ?></label><?php endforeach; ?></fieldset>
<button>Найти</button> <a href="index.php">Сбросить</a> · <a id="new-post" href="add.php">Новая запись</a></form></details>
<main id="desk" aria-label="Рабочий стол"><div class="file about" data-key="about"><button class="open"><span class="icon doc"></span>О блоге</button>
<template><h2>О блоге</h2><p>Меня зовут Макар Смышляев. Я учусь на третьем курсе в группе 8-24.</p><p>У меня тут что-то вроде рабочего стола. На нём лежат вещи, которым обычно не достаётся отдельной папки: кадр с прогулки, мысль среди ночи или пара строк о музыке. Хочу посмотреть, какой из этих мелочей я через месяц обрадуюсь больше всего.</p></template></div>
<?php foreach ($posts as $p): $id=e($p['id']); $choice=$choices[$p['category_id']] ?? ['slug'=>'notes','name'=>'Без категории']; ?>
<article class="file" data-key="<?= $id ?>"><a class="open" href="view.php?id=<?= $id ?>"><span class="icon <?= e($choice['slug']) ?>"></span><?= e($p['title']) ?></a>
<details class="actions"><summary aria-label="Действия с записью">⋯</summary><nav><a href="view.php?id=<?= $id ?>">Читать</a><a href="edit.php?id=<?= $id ?>">Изменить</a><a href="delete.php?id=<?= $id ?>">Удалить</a></nav></details>
<template><small><?= e($choice['name']) ?> · <?= e(substr($p['created_at'],0,10)) ?></small><h2><?= e($p['title']) ?></h2><p class="prose"><?= e($p['content']) ?></p>
<?php if ($p['continuation']): ?><details><summary>Продолжение записи</summary><p class="prose"><?= e($p['continuation']) ?></p></details><?php endif; ?></template></article>
<?php endforeach; ?><?php if (!$posts): ?><p class="empty">Записей не найдено. <a href="index.php">Сбросить поиск</a></p><?php endif; ?>
</main>
<div id="windows"></div><nav id="context" hidden></nav><script src="../js/desktop.js"></script></body></html>
