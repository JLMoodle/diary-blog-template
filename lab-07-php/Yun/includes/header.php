
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Мой дневник') ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>
    <h1>Мой дневник</h1>

    <nav>
        <a href="index.php"
           class="<?= $pageTitle === 'Главная' ? 'active' : '' ?>">
            Главная
        </a>

        <a href="about.php"
           class="<?= $pageTitle === 'О блоге' ? 'active' : '' ?>">
            О блоге
        </a>
    </nav>
</header>
