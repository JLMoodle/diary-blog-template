
<?php
require __DIR__ . '/includes/functions.php';

$pageTitle = 'Главная';

require __DIR__ . '/includes/header.php';

$posts = getPosts();
?>

<div class="layout">
    <main>
        <h2>Последние записи</h2>

        <section id="posts">

            <?php foreach ($posts as $post): ?>

                <article class="post"
                         data-category="<?= e($post['category']) ?>">

                    <h3><?= e($post['title']) ?></h3>

                    <time datetime="<?= e($post['date']) ?>">
                        <?= e(date('d.m.Y', strtotime($post['date']))) ?>
                    </time>

                    <p><?= e($post['content']) ?></p>

                    <a class="read-more" href="#">
                        Читать далее →
                    </a>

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
