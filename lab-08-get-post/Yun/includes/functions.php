
<?php

session_start();

// Экранирование данных
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Получение записей блога
function getPosts(): array {
    $basePosts = [
        [
            'id' => 4,
            'title' => 'Зачем студенту GitHub',
            'content' => 'GitHub помогает хранить проекты, отслеживать изменения в коде и работать над заданиями. Во время лабораторных работ я постепенно учусь пользоваться Git и GitHub.',
            'category' => 'study',
            'date' => '2026-11-17',
            'author' => 'Yun'
        ],
        [
            'id' => 2,
            'title' => 'Первые шаги в JavaScript',
            'content' => 'Сегодня я начала изучать JavaScript. Сначала работа с переменными и функциями кажется непривычной, но с каждой практической работой становится понятнее.',
            'category' => 'technology',
            'date' => '2026-11-15',
            'author' => 'Yun'
        ],
        [
            'id' => 3,
            'title' => 'Как я организую учебное время',
            'content' => 'Чтобы успевать выполнять лабораторные и самостоятельные работы, я стараюсь заранее распределять задачи и не откладывать всё на последний день.',
            'category' => 'life',
            'date' => '2026-11-12',
            'author' => 'Yun'
        ],
        [
            'id' => 1,
            'title' => 'Мой путь в информационных технологиях',
            'content' => 'Обучение по специальности ИСиТ открыло для меня много нового. Я постепенно знакомлюсь с программированием, базами данных и разработкой информационных систем.',
            'category' => 'study',
            'date' => '2026-11-10',
            'author' => 'Yun'
        ],
        [
            'id' => 5,
            'title' => 'Технологии и свободное время',
            'content' => 'Мне интересно узнавать о новых технологиях, программах и возможностях искусственного интеллекта. Даже в свободное время можно найти что-нибудь полезное для развития.',
            'category' => 'hobby',
            'date' => '2026-11-08',
            'author' => 'Yun'
        ]
    ];

    return array_merge($_SESSION['user_posts'] ?? [], $basePosts);
}

// Список допустимых категорий
function getCategories(): array {
    return [
        'study' => 'Учёба',
        'hobby' => 'Хобби',
        'technology' => 'Технологии',
        'life' => 'Личная жизнь'
    ];
}

// Добавление новой записи
function addPost(array $post): void {
    if (!isset($_SESSION['user_posts'])) {
        $_SESSION['user_posts'] = [];
    }

    array_unshift($_SESSION['user_posts'], $post);
}
