
<?php

require_once __DIR__ . '/../includes/functions.php';

$basePath = '../';

// Получаем ID записи
$id = getPostId($_GET['id'] ?? 0);

// Получаем запись из базы
$post = getPost($id);

// Проверяем существование записи
if (!$post) {
    http_response_code(404);
    $pageTitle = 'Запись не найдена';

    require __DIR__ . '/../includes/header.php';

    echo '<div class="layout"><main>';
    echo '<h2>404 — Запись не найдена</h2>';
    echo '<a href="../index.php">Вернуться на главную</a>';
    echo '</main></div>';

    require __DIR__ . '/../includes/footer.php';
    exit;
}

$pageTitle = $post['title'];
$categories = getCategories();

require __DIR__ . '/../includes/header.php';
?>

<div class="layout">
    <main>
        <article class="post-card">

            <h2><?= e($post['title']) ?></h2>

            <p class="post-meta">
                <?= e(date('d.m.Y', strtotime($post['created_at']))) ?>
                ·
                <?= e($categories[$post['category']] ?? 'Без категории') ?>
            </p>

            <p><?= nl2br(e($post['content'])) ?></p>

            <div class="post-actions">

                <a href="../index.php">← Назад</a>

                <a href="edit.php?id=<?= e((string) $id) ?>">
                    Изменить
                </a>

                <a class="delete-link"
                   href="delete.php?id=<?= e((string) $id) ?>">
                    Удалить
                </a>

            </div>

        </article>
    </main>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
