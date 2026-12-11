<?php
/**
 * includes/functions.php — вспомогательные функции (лабы 7–8).
 * Автор: Валентин Монахов.
 *
 * ВНИМАНИЕ: всё, что попадает на страницу, выводится только через e().
 */

/**
 * Экранирование вывода: спецсимволы превращаются в HTML-сущности.
 * Нужна даже для «своих» данных: завтра они придут из формы или из БД.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Категории блога: slug => подпись.
 */
function getCategories(): array
{
    return [
        'study'  => 'Учёба',
        'chess'  => 'Шахматы',
        'travel' => 'Путешествия',
        'tech'   => 'Технологии',
    ];
}

/**
 * Подпись категории по slug (если slug неизвестен — возвращаем его же).
 */
function categoryLabel(string $slug): string
{
    return getCategories()[$slug] ?? $slug;
}

/**
 * Дата «2026-10-03» -> «3 октября 2026».
 */
function formatDate(string $isoDate): string
{
    $months = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня',
        'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
    [$year, $month, $day] = array_map('intval', explode('-', $isoDate));
    return $day . ' ' . $months[$month - 1] . ' ' . $year;
}

/**
 * Базовые записи блога (в лабе 9 их заменит таблица posts в MySQL).
 */
function getBasePosts(): array
{
    return [
        [
            'id'       => 1,
            'title'    => 'Первые недели семестра',
            'content'  => 'Начался новый семестр: клиент-серверные приложения, базы данных и английский для IT. Веду дневник, чтобы видеть, как растёт мой уровень от недели к неделе.',
            'category' => 'study',
            'date'     => '2026-09-02',
        ],
        [
            'id'       => 2,
            'title'    => 'Самарканд: Регистан на рассвете',
            'content'  => 'Приехал на площадь Регистан до открытия, когда там почти нет людей. Утренний свет на майолике медресе стоит ранней электрички.',
            'category' => 'travel',
            'date'     => '2026-10-03',
        ],
        [
            'id'       => 3,
            'title'    => 'Почему я полюбил Git',
            'content'  => 'Раньше у меня были папки «курсовая_финал_2» и «курсовая_финал_точно». Теперь есть коммиты с понятными сообщениями и возможность вернуться к любой версии проекта за секунду.',
            'category' => 'tech',
            'date'     => '2026-10-12',
        ],
        [
            'id'       => 4,
            'title'    => 'Бухара: прогулка по старому городу',
            'content'  => 'Провёл выходные в Бухаре. Торговые купола, медресе Мири-Араб и чай в тихом дворике — лучший способ перезагрузить голову перед новым учебным месяцем.',
            'category' => 'travel',
            'date'     => '2026-10-18',
        ],
        [
            'id'       => 5,
            'title'    => 'Как я готовлюсь к зимней сессии',
            'content'  => 'Разбил предметы по неделям, составил список вопросов по базам данных и информационной безопасности и договорился сам с собой: два часа учёбы без телефона каждый вечер.',
            'category' => 'study',
            'date'     => '2026-11-05',
        ],
        [
            'id'       => 6,
            'title'    => 'Университетский шахматный турнир',
            'content'  => 'В субботу сыграл в турнире нашего факультета: четыре победы, одна ничья и одно обидное поражение из-за зевка ладьи. Итог — третье место и понимание, что эндшпили надо учить системно.',
            'category' => 'chess',
            'date'     => '2026-11-21',
        ],
    ];
}

/**
 * Путь к файлу с записями, добавленными через форму (временное хранилище до лабы 9).
 * Путь строится через __DIR__ — работает и в Windows.
 */
function userPostsFile(): string
{
    return __DIR__ . '/../data/user_posts.json';
}

/**
 * Записи, добавленные через форму.
 */
function getUserPosts(): array
{
    $file = userPostsFile();
    if (!is_readable($file)) {
        return [];
    }
    $data = json_decode((string) file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

/**
 * Сохраняет новую запись и возвращает её id.
 */
function addUserPost(array $post): int
{
    $posts = getUserPosts();
    $post['id'] = 1000 + count($posts) + 1;
    $posts[] = $post;
    file_put_contents(
        userPostsFile(),
        json_encode($posts, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        LOCK_EX
    );
    return $post['id'];
}

/**
 * Все записи: базовые + добавленные через форму.
 */
function getPosts(): array
{
    return array_merge(getBasePosts(), getUserPosts());
}

/**
 * Фильтр записей: поиск $q по заголовку и тексту (без учёта регистра)
 * и необязательная категория $category.
 */
function filterPosts(array $posts, string $q, string $category): array
{
    return array_values(array_filter($posts, function ($post) use ($q, $category) {
        if ($category !== '' && $post['category'] !== $category) {
            return false;
        }
        if ($q === '') {
            return true;
        }
        return mb_stripos($post['title'], $q) !== false
            || mb_stripos($post['content'], $q) !== false;
    }));
}

/**
 * Сортировка записей: новые сверху (при равных датах — по id).
 */
function sortByDateDesc(array $posts): array
{
    usort($posts, function ($a, $b) {
        return [$b['date'], $b['id']] <=> [$a['date'], $a['id']];
    });
    return $posts;
}
