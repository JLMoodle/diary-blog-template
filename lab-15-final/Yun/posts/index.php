<?php

require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Все записи';
$basePath = '../';

$posts = getPosts();

require __DIR__ . '/../includes/header.php';
?>

<div class="layout">
    <main>

        <h2>Все записи</h2>

        <?php if (is_logged_in()): ?>
            <p>
                <a href="add.php">+ Добавить запись</a>
            </p>
        <?php endif; ?>

        <?php if (empty($posts)): ?>
            <p>Записей пока нет.</p>
        <?php endif; ?>

        <?php foreach ($posts as $post): ?>

            <article class="post-card">

                <h3><?= e($post['title']) ?></h3>

                <p class="post-meta">
                    <?= e($post['author'] ?? 'Без автора') ?>
                    ·
                    <?= e(date('d.m.Y', strtotime($post['created_at']))) ?>
                </p>

                <p>
                    <?= e(mb_strimwidth($post['content'], 0, 150, '...')) ?>
                </p>


                <div class="post-actions">

                    <a href="view.php?id=<?= e((string) $post['id']) ?>">
                        Читать
                    </a>

                    <?php if (canEditPost($post)): ?>

                        <a href="edit.php?id=<?= e((string) $post['id']) ?>">
                            Изменить
                        </a>

                        <a class="delete-link"
                           href="delete.php?id=<?= e((string) $post['id']) ?>">
                            Удалить
                        </a>

                    <?php endif; ?>

                </div>

            </article>

        <?php endforeach; ?>

    </main>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
