<?php

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function getPosts(): array {
    return [
        ['id' => 1, 'title' => 'Переход на PHP', 'content' => 'Вынес записи в массив PHP и подключил общие фрагменты.', 'category' => 'study', 'date' => '2026-12-08'],
        ['id' => 2, 'title' => 'Экранирование вывода', 'content' => 'Использую функцию e() для безопасного вывода текста.', 'category' => 'tech', 'date' => '2026-12-09'],
        ['id' => 3, 'title' => 'Шапка и подвал', 'content' => 'Собираю страницу через require с header.php и footer.php.', 'category' => 'study', 'date' => '2026-12-10'],
        ['id' => 4, 'title' => 'Цикл foreach', 'content' => 'Печатаю карточки записей на сервере в цикле foreach.', 'category' => 'tech', 'date' => '2026-12-11'],
        ['id' => 5, 'title' => 'Локальный сервер PHP', 'content' => 'Запускаю приложение через php -S localhost:8000 -t .', 'category' => 'life', 'date' => '2026-12-12'],
    ];
}
