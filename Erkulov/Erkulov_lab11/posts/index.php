<?php
require __DIR__ . '/../includes/functions.php';
$pageTitle = 'Все записи';
require __DIR__ . '/../includes/header.php';

$posts = getPosts();
?>
<main class="layout">
    <h2>Все записи</h2>
    <p><a href="add.php" class="btn">Добавить запись</a></p>

    <?php if (count($posts) === 0): ?>
        <p>Записей нет.</p>
    <?php endif; ?>

    <?php foreach ($posts as $post): ?>
        <article class="post">
            <h3><?= e($post['title']) ?></h3>
            <time datetime="<?= e($post['created_at']) ?>"><?= e($post['created_at']) ?></time>
            <p><?= e($post['content']) ?></p>
            <div class="actions">
                <a href="view.php?id=<?= $post['id'] ?>">Читать</a>
                <a href="edit.php?id=<?= $post['id'] ?>">Изменить</a>
                <a href="delete.php?id=<?= $post['id'] ?>">Удалить</a>
            </div>
        </article>
    <?php endforeach; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>