<?php
require_once __DIR__ . '/db.php';

// Сессия нужна для flash-сообщений после редиректов (PRG).
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * includes/functions.php — вспомогательные функции (лабы 7–11).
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
 * Статусы записи (ENUM posts.status из лабы 10): значение => подпись.
 */
function getStatuses(): array
{
    return ['published' => 'Опубликована', 'draft' => 'Черновик'];
}

/**
 * READ (одна запись): SELECT ... WHERE id = ?.
 * fetch() возвращает false, если строки нет, — это и есть сигнал для 404.
 */
function getPost(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT p.id, p.title, p.content, p.status, p.created_at, p.updated_at,
                c.slug AS category, c.name AS category_name, u.username AS author
         FROM posts p
         JOIN categories c ON c.id = p.category_id
         LEFT JOIN users u ON u.id = p.user_id
         WHERE p.id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * READ (список для страницы «Все записи»): включая черновики.
 */
function getAllPosts(): array
{
    return db()->query(
        'SELECT p.id, p.title, p.content, p.status, p.created_at, c.name AS category_name
         FROM posts p JOIN categories c ON c.id = p.category_id
         ORDER BY p.created_at DESC, p.id DESC'
    )->fetchAll();
}

/**
 * CREATE: INSERT. Категория ищется по slug прямо в INSERT ... SELECT.
 * Автор — пользователь с id = 1 (valentin), пока нет входа в систему.
 * Возвращает id новой записи или 0, если такой категории нет.
 */
function addPost(string $title, string $content, string $categorySlug, string $status = 'published'): int
{
    $stmt = db()->prepare(
        'INSERT INTO posts (title, content, category_id, user_id, status)
         SELECT ?, ?, id, 1, ? FROM categories WHERE slug = ?'
    );
    $stmt->execute([$title, $content, $status, $categorySlug]);
    return (int) db()->lastInsertId();
}

/**
 * UPDATE: всегда с WHERE id = ?, иначе обновится вся таблица.
 */
function updatePost(int $id, string $title, string $content, string $categorySlug, string $status): bool
{
    $stmt = db()->prepare(
        'UPDATE posts
         SET title = ?, content = ?, status = ?,
             category_id = (SELECT id FROM categories WHERE slug = ?)
         WHERE id = ?'
    );
    $stmt->execute([$title, $content, $status, $categorySlug, $id]);
    return true;
}

/**
 * DELETE: тоже только с WHERE id = ?. Возвращает число удалённых строк.
 */
function deletePost(int $id): int
{
    $stmt = db()->prepare('DELETE FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->rowCount();
}

/**
 * Серверная валидация формы записи. Возвращает массив ошибок (пустой = всё в порядке).
 */
function validatePost(array $data): array
{
    $errors = [];
    if (mb_strlen($data['title']) < 3) {
        $errors['title'] = 'Заголовок — минимум 3 символа';
    } elseif (mb_strlen($data['title']) > 200) {
        $errors['title'] = 'Заголовок — не длиннее 200 символов';
    }
    if (!array_key_exists($data['category'], getCategories())) {   // белый список
        $errors['category'] = 'Выберите категорию из списка';
    }
    if (mb_strlen($data['content']) < 20) {
        $errors['content'] = 'Текст — минимум 20 символов';
    }
    if (!array_key_exists($data['status'], getStatuses())) {
        $errors['status'] = 'Выберите статус из списка';
    }
    return $errors;
}

/**
 * Flash-сообщение: кладём в сессию перед редиректом, показываем один раз.
 */
function setFlash(string $message, string $type = 'ok'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function popFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Показывает 404 внутри обычного шаблона и завершает скрипт.
 */
function notFound(): void
{
    http_response_code(404);
    $pageTitle  = 'Запись не найдена';
    $activePage = '';
    require __DIR__ . '/header.php';
    echo '<div class="layout layout-single"><main><section class="card">'
       . '<h2>Запись не найдена</h2>'
       . '<p>Такой записи нет или она уже удалена.</p>'
       . '<p><a class="btn" href="/posts/index.php">К списку записей</a></p>'
       . '</section></main></div>';
    require __DIR__ . '/footer.php';
    exit;
}
