<?php

if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off'
    ]);

    session_start();
}

require_once __DIR__ . '/db.php';

// Безопасный вывод данных
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}


// Получение всех опубликованных записей
function getPosts(): array {

    $sql = "
        SELECT p.*,
               p.created_at AS date,
               COALESCE(u.username, 'Без автора') AS author
        FROM posts p
        LEFT JOIN users u ON u.id = p.user_id
        WHERE p.status = 'published'
        ORDER BY p.created_at DESC, p.id DESC
    ";

    return db()->query($sql)->fetchAll();
}


// Получение одной записи
function getPost(int $id): ?array {

    $sql = "
        SELECT p.*,
               p.created_at AS date,
               COALESCE(u.username, 'Без автора') AS author,
               u.username AS author_name
        FROM posts p
        LEFT JOIN users u ON u.id = p.user_id
        WHERE p.id = ?
    ";

    $stmt = db()->prepare($sql);
    $stmt->execute([$id]);

    $post = $stmt->fetch();

    return $post ?: null;
}

// Список категорий
function getCategories(): array {
    return [
        'study' => 'Учёба',
        'hobby' => 'Хобби',
        'technology' => 'Технологии',
        'life' => 'Личная жизнь'
    ];
}

// Получение ID категории
function getCategoryId(string $slug): ?int {
    $stmt = db()->prepare(
        'SELECT id FROM categories WHERE slug = ?'
    );

    $stmt->execute([$slug]);

    $id = $stmt->fetchColumn();

    return $id === false ? null : (int) $id;
}


// CREATE — добавление записи
function addPost(array $post): int {

    require_login();

    $userId = (int) $_SESSION['user_id'];

    $categoryId = getCategoryId($post['category']);
    $slug = 'post-' . bin2hex(random_bytes(8));

    $stmt = db()->prepare(
        'INSERT INTO posts
        (title, content, category, category_id,
         slug, status, user_id)
        VALUES (?, ?, ?, ?, ?, ?, ?)'
    );

    $stmt->execute([
        $post['title'],
        $post['content'],
        $post['category'],
        $categoryId,
        $slug,
        'published',
        $userId
    ]);

    return (int) db()->lastInsertId();
}

// UPDATE — редактирование записи
function updatePost(int $id, array $post): void {
    $categoryId = getCategoryId($post['category']);

    $stmt = db()->prepare(
        'UPDATE posts
         SET title = ?, content = ?,
             category = ?, category_id = ?
         WHERE id = ?'
    );

    $stmt->execute([
        $post['title'],
        $post['content'],
        $post['category'],
        $categoryId,
        $id
    ]);
}

// DELETE — удаление записи
function deletePost(int $id): void {
    $stmt = db()->prepare(
        'DELETE FROM posts WHERE id = ?'
    );

    $stmt->execute([$id]);
}

// Проверка ID записи
function getPostId($value): int {
    if (!is_string($value) && !is_int($value)) {
        return 0;
    }

    return (int) filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
}

// Получение значения формы
function formValue($value): string {
    return is_string($value) ? trim($value) : '';
}

// Серверная валидация
function validatePost(array $post): array {
    $errors = [];

    if (mb_strlen($post['title']) < 3) {
        $errors['title'] =
            'Заголовок должен содержать минимум 3 символа.';
    } elseif (mb_strlen($post['title']) > 200) {
        $errors['title'] =
            'Заголовок не должен превышать 200 символов.';
    }

    if (mb_strlen($post['content']) < 20) {
        $errors['content'] =
            'Текст должен содержать минимум 20 символов.';
    }

    if (!array_key_exists(
        $post['category'], getCategories()
    )) {
        $errors['category'] =
            'Выберите допустимую категорию.';
    }

    return $errors;
}

// Лабораторная работа №12
const PER_PAGE = 5;

function getPostFilters(string $q, string $category): array {
    $where = ["p.status = 'published'"];
    $params = [];

    $q = trim($q);

    if ($q !== '') {
        $pattern = '%' . strtr($q, [
            '!' => '!!',
            '%' => '!%',
            '_' => '!_'
        ]) . '%';

        $where[] = "(
            MATCH(p.title, p.content) AGAINST (?)
            OR p.title LIKE ? ESCAPE '!'
            OR p.content LIKE ? ESCAPE '!'
        )";

        $params[] = $q;
        $params[] = $pattern;
        $params[] = $pattern;
    }

    if ($category !== '') {
        $where[] = 'c.slug = ?';
        $params[] = $category;
    }

    return [
        implode(' AND ', $where),
        $params
    ];
}

// Получение записей с автором и категорией
function getPostsWithMeta(
    int $page,
    string $q = '',
    string $category = ''
): array {

    [$where, $params] = getPostFilters($q, $category);

    $offset = ($page - 1) * PER_PAGE;

    $sql = "
        SELECT p.*,
               u.username AS author_name,
               c.name AS category_name,
               c.slug AS category_slug
        FROM posts p
        LEFT JOIN users u ON u.id = p.user_id
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE $where
        ORDER BY p.created_at DESC, p.id DESC
        LIMIT ? OFFSET ?
    ";

    $stmt = db()->prepare($sql);

    $position = 1;

    foreach ($params as $param) {
        $stmt->bindValue(
            $position++, $param, PDO::PARAM_STR
        );
    }

    $stmt->bindValue(
        $position++, PER_PAGE, PDO::PARAM_INT
    );

    $stmt->bindValue(
        $position, $offset, PDO::PARAM_INT
    );

    $stmt->execute();

    return $stmt->fetchAll();
}

// Количество записей с учётом фильтров
function getTotalPostsCount(
    string $q = '',
    string $category = ''
): int {

    [$where, $params] = getPostFilters($q, $category);

    $sql = "
        SELECT COUNT(*)
        FROM posts p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE $where
    ";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}// Количество записей в каждой категории
function getCategoryCounts(): array {

    $sql = "
        SELECT c.id, c.name, c.slug,
               COUNT(p.id) AS cnt
        FROM categories c
        LEFT JOIN posts p
            ON p.category_id = c.id
            AND p.status = 'published'
        GROUP BY c.id, c.name, c.slug
        ORDER BY c.name
    ";

    return db()->query($sql)->fetchAll();
}

// Последние пять комментариев
function getRecentComments(): array {

    $sql = "
        SELECT c.content, c.created_at,
               p.title, p.id AS post_id
        FROM comments c
        JOIN posts p ON p.id = c.post_id
        WHERE c.status = 'approved'
          AND p.status = 'published'
        ORDER BY c.created_at DESC, c.id DESC
        LIMIT 5
    ";

    return db()->query($sql)->fetchAll();
}

// Формирование адреса страницы
function pageUrl(
    int $page,
    string $q = '',
    string $category = ''
): string {

    $params = ['page' => $page];

    if ($q !== '') {
        $params['q'] = $q;
    }

    if ($category !== '') {
        $params['category'] = $category;
    }

    return 'index.php?' . http_build_query($params);
}


// Создание CSRF-токена
function csrf_token(): string {

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] =
            bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}


// Скрытое поле формы
function csrf_field(): void {

    echo '<input type="hidden" name="csrf_token" value="'
        . e(csrf_token()) . '">';
}


// Проверка CSRF-токена
function verify_csrf(): bool {

    $sent = $_POST['csrf_token'] ?? '';
    $stored = $_SESSION['csrf_token'] ?? '';

    return is_string($sent)
        && is_string($stored)
        && $stored !== ''
        && hash_equals($stored, $sent);
}


// Защита POST-запросов
function require_csrf(): void {

    if ($_SERVER['REQUEST_METHOD'] === 'POST'
        && !verify_csrf()) {

        http_response_code(403);

        echo 'CSRF-проверка не пройдена.';

        exit;
    }
}

// Проверка авторизации пользователя
function is_logged_in(): bool {

    return !empty($_SESSION['user_id']);
}


// Запрет доступа без авторизации
function require_login(): void {

    if (!is_logged_in()) {

        header('Location: ../users/login.php');
        exit;
    }
}


// Получение ID текущего пользователя
function currentUserId(): ?int {

    return is_logged_in()
        ? (int) $_SESSION['user_id']
        : null;
}


// Проверка роли администратора
function isAdmin(): bool {

    $userId = currentUserId();

    if ($userId === null) {
        return false;
    }

    $stmt = db()->prepare(
        'SELECT role FROM users WHERE id = ?'
    );

    $stmt->execute([$userId]);

    return $stmt->fetchColumn() === 'admin';
}


// Проверка права изменять запись
function canEditPost(array $post): bool {

    $userId = currentUserId();

    if ($userId === null) {
        return false;
    }

    if ($userId === (int) ($post['user_id'] ?? 0)) {
        return true;
    }

    return isAdmin();
}


// Проверка права просмотра записи
function canViewPost(array $post): bool {

    if ($post['status'] === 'published') {
        return true;
    }

    return canEditPost($post);
}


// Запрет изменения чужой записи
function requirePostEdit(array $post): void {

    if (!canEditPost($post)) {

        http_response_code(403);

        echo '403 — У вас нет прав на изменение этой записи.';

        exit;
    }
}
