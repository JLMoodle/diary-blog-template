<?php

require_once __DIR__ . '/../includes/functions.php';

require_csrf();
require_login();

$pageTitle = 'Удаление записи';
$basePath = '../';

// Получаем запись по ID
$id = getPostId($_GET['id'] ?? 0);
$post = getPost($id);

// Проверяем существование записи
if (!$post) {
    http_response_code(404);
    exit('404 — Запись не найдена');
}

// Проверяем право на удаление
requirePostEdit($post);

// Удаляем запись только после подтверждения
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $confirmedId = getPostId($_POST['id'] ?? 0);

    if ($confirmedId !== $id) {
        http_response_code(400);
        exit('Некорректный ID записи');
    }

    deletePost($id);

    header('Location: index.php', true, 303);
    exit;
}

require __DIR__ . '/../includes/header.php';
?>

<div class="layout">
    <main>
        <section class="about-content">

            <h2>Удаление записи</h2>

            <p>Вы действительно хотите удалить запись:</p>

            <h3><?= e($post['title']) ?></h3>

            <p class="error">
                Это действие нельзя отменить.
            </p>

            <form method="post" action="">

                <?php csrf_field(); ?>

                <input type="hidden"
                       name="id"
                       value="<?= e((string) $id) ?>">

                <div class="post-actions">

                    <button type="submit" class="danger-button">
                        Да, удалить
                    </button>

                    <a href="view.php?id=<?= e((string) $id) ?>">
                        Отмена
                    </a>

                </div>

            </form>

        </section>
    </main>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
