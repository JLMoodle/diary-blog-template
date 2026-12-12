<?php
session_start();

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function getCategories(): array {
    return [
        'study' => 'Учёба',
        'hobby' => 'Хобби',
        'tech' => 'Технологии',
        'life' => 'Жизнь'
    ];
}

function getPosts(): array {
    // Базовые записи
    $basePosts = [
        [
            'id' => 1,
            'title' => 'Как я начал учить JavaScript',
            'content' => 'Первая неделя прошла тяжело: переменные, функции, области видимости. Но уже через пару дней я написал свой первый калькулятор.',
            'category' => 'study',
            'date' => '2026-02-10',
            'author' => 'Иван'
        ],
        [
            'id' => 2,
            'title' => 'Моё хобби — плёночная фотография',
            'content' => 'Купил старую «Зенит» на барахолке и впервые проявил плёнку сам. Это магия: ждёшь неделю, а потом видишь кадры.',
            'category' => 'hobby',
            'date' => '2026-02-05',
            'author' => 'Иван'
        ],
        [
            'id' => 3,
            'title' => 'Технологии в учёбе: заметки в Markdown',
            'content' => 'Перешёл на Markdown для конспектов — и больше не возвращаюсь к Word. Просто, быстро и удобно синхронизировать.',
            'category' => 'tech',
            'date' => '2026-01-28',
            'author' => 'Иван'
        ]
    ];

    // Объединяем с записями, добавленными в текущей сессии
    if (isset($_SESSION['user_posts'])) {
        return array_merge($_SESSION['user_posts'], $basePosts);
    }
    return $basePosts;
}