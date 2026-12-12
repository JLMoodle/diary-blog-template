<?php
require_once __DIR__ . '/db.php';

/**
 * includes/functions.php — вспомогательные функции (лабы 7–10).
 * Автор: Валентин Манахов.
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
 * Записи из таблицы posts (лаба 9) — один SELECT с JOIN на categories.
 * Пользовательские значения $q и $category передаются ТОЛЬКО параметрами
 * prepared statement, в строку SQL они не подставляются.
 * Столбцы date и category оставлены под те же имена, что и раньше, чтобы
 * шаблоны страниц не менялись.
 */
function getPosts(string $q = '', string $category = ''): array
{
    $sql = 'SELECT p.id, p.title, p.content, DATE(p.created_at) AS date,
                   c.slug AS category, c.name AS category_name
            FROM posts p
            JOIN categories c ON c.id = p.category_id';
    $where  = ["p.status = 'published'"];   // лаба 10: черновики (ENUM draft) на сайте не показываем
    $params = [];

    if ($category !== '') {
        $where[]  = 'c.slug = ?';
        $params[] = $category;
    }
    if ($q !== '') {
        $where[]  = '(p.title LIKE ? OR p.content LIKE ?)';
        $like     = '%' . addcslashes($q, '%_\\') . '%';   // % и _ из ввода — обычные символы
        $params[] = $like;
        $params[] = $like;
    }
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY p.created_at DESC, p.id DESC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Добавляет запись. Категория ищется по slug прямо в INSERT ... SELECT.
 * Лаба 10: автор записи — пользователь с id = 1 (valentin), пока нет входа в систему.
 * Возвращает id новой записи или 0, если такой категории нет.
 */
function addPost(string $title, string $content, string $categorySlug): int
{
    $stmt = db()->prepare(
        'INSERT INTO posts (title, content, category_id, user_id)
         SELECT ?, ?, id, 1 FROM categories WHERE slug = ?'
    );
    $stmt->execute([$title, $content, $categorySlug]);
    return (int) db()->lastInsertId();
}
