<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — Мой дневник</title>
    <link rel="stylesheet" href="<?= e($rootPrefix ?? '') ?>css/style.css">
</head>
<body>
    <header>
        <h1><span class="book" aria-hidden="true">▤</span> Мой дневник</h1>
        <nav>
            <a href="<?= e($rootPrefix ?? '') ?>index.php"<?= $pageTitle === 'Главная' ? ' aria-current="page"' : '' ?>>Главная</a>
            <a href="<?= e($rootPrefix ?? '') ?>about.php"<?= $pageTitle === 'О блоге' ? ' aria-current="page"' : '' ?>>О блоге</a>
        </nav>
    </header>
