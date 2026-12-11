<?php
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/feed.php';
$choices = getCategoryCounts();
$comments = getRecentComments();
$q = field($_GET, 'q');
$category = field($_GET, 'category');
[$posts, $currentPage, $pages] = getFeed($q, $category, (int)field($_GET, 'page'));
page('Рабочий стол', false);
?>
<header class="desk-head"><a class="home" href="index.php">Мой дневник</a>
<details class="search"><summary>⌕　Поиск по дневнику</summary><form method="get">
<input type="search" aria-label="Поиск записей" name="q" value="<?= e($q) ?>" placeholder="Название или текст">
<fieldset><legend>Категории</legend><label><input type="radio" name="category" value="" <?= $category===''?'checked':'' ?>>Все</label>
<?php foreach ($choices as $id=>$choice): ?><label><input type="radio" name="category" value="<?= e($id) ?>" <?= $category===(string)$id?'checked':'' ?>><?= e($choice['name']) ?></label><?php endforeach; ?></fieldset>
<button>Найти</button> <a href="index.php">Сбросить</a> · <a id="new-post" href="add.php">Новая запись</a></form></details>
<details class="categories"><summary>Категории</summary>
<aside class="widget" aria-label="Категории и последние комментарии">
    <ul><?php foreach ($choices as $id => $choice): ?>
        <li><a href="<?= e(feedLink(1, $q, (string)$id)) ?>"><?= e($choice['name']) ?></a><span><?= e($choice['total']) ?></span></li>
    <?php endforeach; ?></ul>
    <a class="reset" href="index.php">Сбросить</a>
    <h2>Последние комментарии</h2>
    <?php if (!$comments): ?><p>Комментариев пока нет.</p><?php endif; ?>
    <?php foreach ($comments as $comment): ?>
        <p><a href="view.php?id=<?= e($comment['post_id']) ?>"><?= e($comment['title']) ?></a><br><?= e($comment['content']) ?></p>
    <?php endforeach; ?>
</aside></details>
</header>
<main id="desk" aria-label="Рабочий стол"><div class="file about" data-key="about"><button class="open"><span class="icon doc"></span>О блоге</button>
<template><h2>О блоге</h2><p>Меня зовут Макар Смышляев. Я учусь на третьем курсе в группе 8-24.</p><p>У меня тут что-то вроде рабочего стола. На нём лежат вещи, которым обычно не достаётся отдельной папки: кадр с прогулки, мысль среди ночи или пара строк о музыке. Хочу посмотреть, какой из этих мелочей я через месяц обрадуюсь больше всего.</p></template></div>
<?php foreach ($posts as $p): $id=e($p['id']); ?>
<article class="file" data-key="<?= $id ?>"><a class="open" href="view.php?id=<?= $id ?>"><span class="icon <?= e($p['category_slug'] ?? 'notes') ?>"></span><?= e($p['title']) ?></a>
<details class="actions"><summary aria-label="Действия с записью">⋯</summary><nav><a href="view.php?id=<?= $id ?>">Читать</a><a href="edit.php?id=<?= $id ?>">Изменить</a><a href="delete.php?id=<?= $id ?>">Удалить</a></nav></details>
<template><small><?= e($p['author_name'] ?? 'Без автора') ?> · <?= e($p['category_name'] ?? 'Без категории') ?> · <?= e(substr($p['created_at'],0,10)) ?></small><h2><?= e($p['title']) ?></h2><p class="prose"><?= e($p['content']) ?></p>
<?php if ($p['continuation']): ?><details><summary>Продолжение записи</summary><p class="prose"><?= e($p['continuation']) ?></p></details><?php endif; ?></template></article>
<?php endforeach; ?><?php if (!$posts): ?><p class="empty">Записей не найдено. <a href="index.php">Сбросить поиск</a></p><?php endif; ?>
</main>

<?php if ($pages > 1): ?>
<nav class="pager" aria-label="Страницы записей">
    <?php if ($currentPage > 1): ?><a href="<?= e(feedLink($currentPage-1,$q,$category)) ?>">‹ Назад</a><?php endif; ?>
    <?php $last = 0; foreach (array_unique(array_merge([1], range(max(1,$currentPage-1),min($pages,$currentPage+1)), [$pages])) as $n): ?>
        <?php if ($n > $last+1): ?><span>…</span><?php endif; $last=$n; ?>
        <a href="<?= e(feedLink($n,$q,$category)) ?>" <?= $currentPage===$n?'aria-current="page"':'' ?>><?= e($n) ?></a>
    <?php endforeach; ?>
    <?php if ($currentPage < $pages): ?><a href="<?= e(feedLink($currentPage+1,$q,$category)) ?>">Вперёд ›</a><?php endif; ?>
</nav>
<?php endif; ?>
<div id="windows"></div><nav id="context" hidden></nav><script src="../js/desktop.js"></script></body></html>
