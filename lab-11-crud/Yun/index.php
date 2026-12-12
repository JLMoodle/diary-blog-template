
<?php
require __DIR__ . '/includes/functions.php';

$pageTitle = 'Главная';

require __DIR__ . '/includes/header.php';

$posts = getPosts();

// Получаем поисковый запрос
$q = trim((string) ($_GET['q'] ?? ''));

// Фильтруем записи по заголовку и содержимому
if ($q !== '') {
    $posts = array_filter($posts, function($post) use ($q) {
        return mb_stripos($post['title'], $q, 0, 'UTF-8') !== false
            || mb_stripos($post['content'], $q, 0, 'UTF-8') !== false;
    });
}
?>

<div class="layout">
    <main>
        <h2>Последние записи</h2>


<form action="index.php" method="get" class="search-form">

    <input type="text"
           name="q"
           placeholder="Поиск по записям..."
           value="<?= e($q) ?>">

    <button type="submit">Поиск</button>

    <?php if ($q !== ''): ?>
        <a href="index.php">Сбросить</a>
    <?php endif; ?>

</form>

<?php if ($q !== ''): ?>
    <p class="search-result">
        Найдено записей: <?= e((string) count($posts)) ?>
    </p>
<?php endif; ?>

<?php if (empty($posts)): ?>
    <p>Записи не найдены.</p>
<?php endif; ?>


        <section id="posts">

            <?php foreach ($posts as $post): ?>

                <article class="post"
                         data-category="<?= e($post['category']) ?>">

                    <h3><?= e($post['title']) ?></h3>

                    <time datetime="<?= e($post['date']) ?>">
                        <?= e(date('d.m.Y', strtotime($post['date']))) ?>
                    </time>

                    <p><?= e($post['content']) ?></p>

                    
<div class="post-actions">

    <a href="posts/view.php?id=<?= e((string) $post['id']) ?>">
        Читать
    </a>

    <a href="posts/edit.php?id=<?= e((string) $post['id']) ?>">
        Изменить
    </a>

    <a class="delete-link"
       href="posts/delete.php?id=<?= e((string) $post['id']) ?>">
        Удалить
    </a>

</div>


                </article>

            <?php endforeach; ?>

        </section>
    </main>

    <aside>
        <h2>Категории</h2>

        <ul id="category-list">
            <li><a href="#" data-category="">Все записи</a></li>
            <li><a href="#study" data-category="study">Учёба</a></li>
            <li><a href="#hobby" data-category="hobby">Хобби</a></li>
            <li><a href="#technology" data-category="technology">Технологии</a></li>
            <li><a href="#life" data-category="life">Личная жизнь</a></li>
        </ul>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
