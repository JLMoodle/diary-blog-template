<?php
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/feed.php';
$q = field($_GET, 'q');
$category = field($_GET, 'category');
[$posts, $currentPage, $pages] = getFeed($q, $category, (int)field($_GET, 'page'));
if (($_SERVER['HTTP_X_DIARY_VIEW'] ?? '') === 'posts') {
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    require __DIR__ . '/../includes/cards.php';
    require __DIR__ . '/../includes/pager.php';
    exit;
}
$choices = getCategoryCounts();
$comments = getRecentComments();
page('Рабочий стол', false);
?>
<header class="desk-head"><details class="account"><summary class="home">Мой дневник</summary><div class="account-panel">
<?php if (isset($_SESSION['user_id'])): ?>
<strong><?= e($_SESSION['username']) ?></strong>
<form method="post" action="../users/logout.php"><?php csrf_field(); ?><button>Выйти</button></form>
<?php else: ?><a href="../users/login.php">Войти</a><a href="../users/register.php">Регистрация</a><?php endif; ?>
</div></details>
<details class="search"><summary>⌕　Поиск по дневнику</summary><form method="get">
<input type="search" aria-label="Поиск записей" name="q" value="<?= e($q) ?>" placeholder="Название или текст">
<fieldset><legend>Категории</legend><label><input type="radio" name="category" value="" <?= $category===''?'checked':'' ?>>Все</label>
<?php foreach ($choices as $id=>$choice): ?><label><input type="radio" name="category" value="<?= e($id) ?>" <?= $category===(string)$id?'checked':'' ?>><?= e($choice['name']) ?></label><?php endforeach; ?></fieldset>
<button>Найти</button> <a href="index.php">Сбросить</a> · <a id="new-post" href="<?= isset($_SESSION['user_id']) ? 'add.php' : '../users/login.php' ?>"><?= isset($_SESSION['user_id']) ? 'Новая запись' : 'Войти для создания записи' ?></a></form></details>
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
<main id="posts" aria-label="Рабочий стол"><div class="file about" data-key="about"><button class="open" data-action="open"><span class="icon doc"></span>О блоге</button>
<template><h2>О блоге</h2><p>Меня зовут Амирбек Гуломов. Я учусь на третьем курсе в группе 8-24.</p><p>У меня тут что-то вроде рабочего стола. На нём лежат вещи, которым обычно не достаётся отдельной папки: кадр с прогулки, мысль среди ночи или пара строк о музыке. Хочу посмотреть, какой из этих мелочей я через месяц обрадуюсь больше всего.</p></template></div>
<?php require __DIR__ . '/../includes/cards.php'; ?>
</main>

<div id="pagination"><?php require __DIR__ . '/../includes/pager.php'; ?></div>
<div id="windows"></div><nav id="context" hidden></nav><script defer src="../js/desktop.js"></script></body></html>
