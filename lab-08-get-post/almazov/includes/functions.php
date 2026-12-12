<?php
/**
 * includes/functions.php — вспомогательные функции (лабы 7–8).
 */

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function base_url(): string
{
    static $base = null;

    if ($base === null) {
        $root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
        $doc  = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $base = ($doc !== '' && str_starts_with($root, $doc)) ? substr($root, strlen($doc)) : '';
    }

    return $base;
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

/** Белый список категорий: slug => название. Только эти значения принимает сервер. */
function getCategories(): array
{
    return [
        'study' => 'Учёба',
        'tech'  => 'Технологии',
        'hobby' => 'Хобби',
        'life'  => 'Жизнь',
    ];
}

function formatDate(string $iso): string
{
    $months = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня',
               'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
    $time = strtotime($iso);

    return $time === false ? $iso : sprintf('%d %s %d', date('j', $time), $months[(int) date('n', $time) - 1], date('Y', $time));
}

/** Файл, в который лаба 8 складывает добавленные через форму записи (в Git не попадает). */
function userPostsFile(): string
{
    return __DIR__ . '/../data/user-posts.json';
}

/** Базовые записи — мои, минимум пять. */
function basePosts(): array
{
    return [
        ['id' => 1, 'title' => 'Зачем мне Git, если я работаю один', 'content' => 'Сделал первый коммит в учебном репозитории. Раньше я копировал папки с названиями вроде «проект_финал_2». Теперь вся история изменений хранится в Git, и любую ошибку можно откатить за секунду.',
         'category' => 'tech', 'date' => '2026-09-02', 'author' => 'Рудольф'],
        ['id' => 2, 'title' => 'Семантика вместо каши из div', 'content' => 'Переписал главную страницу с тегами header, main и article. Код стал читаться как оглавление, а скринридеру сразу понятно, где навигация, а где сами записи дневника.',
         'category' => 'study', 'date' => '2026-09-16', 'author' => 'Рудольф'],
        ['id' => 3, 'title' => 'Утренний бег и дедлайны', 'content' => 'Начал бегать по утрам до пар. Тридцати минут хватает, чтобы голова очистилась и задачи по программированию перестали казаться неподъёмными. Заодно приучаю себя вставать вовремя.',
         'category' => 'hobby', 'date' => '2026-10-01', 'author' => 'Рудольф'],
        ['id' => 4, 'title' => 'CSS-переменные спасли мой вечер', 'content' => 'Захотел сменить акцентный цвет сайта и вместо сорока правок поменял одну строку в :root. После этого понял, зачем нужны custom properties, и теперь выношу в них цвета, отступы и радиусы.',
         'category' => 'tech', 'date' => '2026-10-19', 'author' => 'Рудольф'],
        ['id' => 5, 'title' => 'Как не утонуть в лабораторных', 'content' => 'Расписал все пятнадцать лабораторных по неделям и стараюсь сдавать хотя бы по одной в два дня. Небольшими порциями работать проще, чем в последнюю ночь перед зачётом.',
         'category' => 'life', 'date' => '2026-11-07', 'author' => 'Рудольф'],
        ['id' => 6, 'title' => 'Первая настоящая база данных', 'content' => 'Спроектировал четыре таблицы: users, categories, posts и comments. Больше всего времени ушло на внешние ключи и правила удаления. Теперь понимаю, почему комментарии должны исчезать вместе с записью.',
         'category' => 'study', 'date' => '2026-11-24', 'author' => 'Рудольф'],
        ['id' => 7, 'title' => 'Фильмы про хакеров: что правда, а что нет', 'content' => 'Пересматривал любимые фильмы про взлом и ловил себя на мысли, что настоящая безопасность скучнее: экранирование вывода, подготовленные запросы и токены форм. Зато она реально защищает.',
         'category' => 'hobby', 'date' => '2026-12-05', 'author' => 'Рудольф'],
    ];
}

/** Записи, добавленные через форму. */
function userPosts(): array
{
    $file = userPostsFile();
    if (!is_readable($file)) {
        return [];
    }
    $data = json_decode((string) file_get_contents($file), true);

    return is_array($data) ? $data : [];
}

/** Все записи: базовые + добавленные, новые сверху. */
function getPosts(): array
{
    $posts = array_merge(basePosts(), userPosts());
    usort($posts, fn (array $a, array $b): int => strcmp($b['date'], $a['date']) ?: $b['id'] <=> $a['id']);

    return $posts;
}

/**
 * Серверная валидация формы. Возвращает массив ошибок (пустой — всё в порядке).
 * Длины считаем через mb_strlen: кириллица — многобайтовая.
 */
function validatePost(array $data): array
{
    $errors = [];

    if (mb_strlen($data['title']) < 3) {
        $errors['title'] = 'Заголовок: минимум 3 символа.';
    } elseif (mb_strlen($data['title']) > 200) {
        $errors['title'] = 'Заголовок: максимум 200 символов.';
    }

    if (!array_key_exists($data['category'], getCategories())) {
        $errors['category'] = 'Выберите категорию из списка.';
    }

    if (mb_strlen($data['content']) < 20) {
        $errors['content'] = 'Текст: минимум 20 символов.';
    }

    return $errors;
}

/** Дописывает запись в data/user-posts.json под блокировкой файла. */
function saveUserPost(array $data): void
{
    $file   = userPostsFile();
    $handle = fopen($file, 'c+');
    if ($handle === false) {
        throw new RuntimeException('Не удалось открыть файл данных.');
    }

    flock($handle, LOCK_EX);
    $stored = json_decode((string) stream_get_contents($handle), true);
    $stored = is_array($stored) ? $stored : [];

    $ids    = array_merge(array_column(basePosts(), 'id'), array_column($stored, 'id'));
    $stored[] = [
        'id'       => ($ids ? max($ids) : 0) + 1,
        'title'    => $data['title'],
        'content'  => $data['content'],
        'category' => $data['category'],
        'date'     => date('Y-m-d'),
        'author'   => 'Рудольф',
    ];

    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, json_encode($stored, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    flock($handle, LOCK_UN);
    fclose($handle);
}

/** Поиск и фильтр по категории — на стороне сервера. */
function filterPosts(array $posts, string $q, string $category): array
{
    return array_values(array_filter($posts, function (array $post) use ($q, $category): bool {
        if ($category !== '' && $post['category'] !== $category) {
            return false;
        }
        if ($q === '') {
            return true;
        }

        return mb_stripos($post['title'], $q) !== false || mb_stripos($post['content'], $q) !== false;
    }));
}
