<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function allowedCategories(): array
{
    return [
        'study' => 'Учёба',
        'js' => 'Разработка',
        'notes' => 'Заметки',
        'life' => 'Жизнь',
    ];
}

function getDefaultPosts(): array
{
    return [
        [
            'id' => 1,
            'title' => 'Переход блога на серверный рендеринг PHP',
            'content' => 'Вынесли массив записей в PHP и собираем страницы из общих шаблонов через require.',
            'category' => 'study',
            'date' => '2026-12-14',
        ],
        [
            'id' => 2,
            'title' => 'Разница между GET и POST запросами',
            'content' => 'GET передаёт параметры в строке запроса и подходит для поиска и фильтров, а POST отправляет данные в теле запроса для изменения состояния.',
            'category' => 'js',
            'date' => '2026-12-12',
        ],
        [
            'id' => 3,
            'title' => 'Зачем нужен паттерн PRG (Post/Redirect/Get)',
            'content' => 'После успешной обработки POST-формы делаем редирект через Location и exit, чтобы обновление страницы (F5) не создавало дубликаты.',
            'category' => 'notes',
            'date' => '2026-12-10',
        ],
        [
            'id' => 4,
            'title' => 'Серверная валидация полей формы',
            'content' => 'Проверяем длину заголовка (от 3 символов), длину текста (от 20 символов) и допустимость категории по белому списку на стороне сервера.',
            'category' => 'study',
            'date' => '2026-12-08',
        ],
        [
            'id' => 5,
            'title' => 'Экранирование вывода через htmlspecialchars',
            'content' => 'Любые строки, попадающие в HTML-разметку, пропускаем через функцию e(), чтобы избежать XSS и поломанных тегов.',
            'category' => 'life',
            'date' => '2026-12-06',
        ],
    ];
}

function getPosts(): array
{
    if (!isset($_SESSION['posts']) || !is_array($_SESSION['posts'])) {
        $_SESSION['posts'] = getDefaultPosts();
    }

    return $_SESSION['posts'];
}

function addPost(string $title, string $content, string $category): void
{
    $posts = getPosts();
    $maxId = 0;
    foreach ($posts as $post) {
        if ((int) ($post['id'] ?? 0) > $maxId) {
            $maxId = (int) $post['id'];
        }
    }

    $posts[] = [
        'id' => $maxId + 1,
        'title' => $title,
        'content' => $content,
        'category' => $category,
        'date' => date('Y-m-d'),
    ];

    $_SESSION['posts'] = $posts;
}
