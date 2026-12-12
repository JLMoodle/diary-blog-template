

<?php
$basePath = $basePath ?? '';
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Мой дневник') ?></title>
    <link rel="stylesheet" href="<?= e($basePath) ?>css/style.css">
</head>
<body>

<header>
    <h1>Мой дневник</h1>

    <nav>
        <a href="<?= e($basePath) ?>index.php"
           class="<?= $pageTitle === 'Главная' ? 'active' : '' ?>">
            Главная
        </a>

        <a href="<?= e($basePath) ?>about.php"
           class="<?= $pageTitle === 'О блоге' ? 'active' : '' ?>">
            О блоге
        </a>

        <a href="<?= e($basePath) ?>posts/add.php"
           class="<?= $pageTitle === 'Новая запись' ? 'active' : '' ?>">
            + Добавить запись
        </a>

<a href="<?= e($basePath) ?>posts/index.php"
   class="<?= $pageTitle === 'Все записи' ? 'active' : '' ?>">
    Все записи
</a>

    
<?php if (!empty($_SESSION['user_id'])): ?>

    <span class="user-name">
        <?= e($_SESSION['username'] ?? '') ?>
    </span>

    <form method="post"
          action="<?= e($basePath) ?>users/logout.php"
          class="logout-form">

        <?php csrf_field(); ?>

        <button type="submit">Выйти</button>

    </form>

<?php else: ?>

    <a href="<?= e($basePath) ?>users/login.php">
        Войти
    </a>

    <a href="<?= e($basePath) ?>users/register.php">
        Регистрация
    </a>

<?php endif; ?>


    </nav>
</header>
