
<?php
require __DIR__ . '/includes/functions.php';

$pageTitle = 'Главная';

require __DIR__ . '/includes/header.php';

$posts = getPosts();
?>

<main class="layout">
    <div class="container">
        <h2>Мои записи</h2>

        <?php foreach ($posts as $post): ?>
            <article class="post">
                <h3><?= e($post['title']) ?></h3>

                <time datetime="<?= e($post['date']) ?>">
                    <?= e($post['date']) ?>
                </time>

                <p><?= e($post['content']) ?></p>

                <span class="category">
                    <?= e($post['category']) ?>
                </span>
            </article>
        <?php endforeach; ?>

    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
