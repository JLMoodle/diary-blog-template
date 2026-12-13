<?php
require_once __DIR__ . '/db.php';

// Заголовки безопасности (лаба 14): до любого вывода.
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

// Сессия: flash-сообщения, вход пользователя и CSRF-токен.
// Cookie недоступна из JavaScript (HttpOnly) и не уходит с чужих сайтов при POST (SameSite=Lax).
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * includes/functions.php — вспомогательные функции (лабы 7–11).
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
 * Сколько записей показывать на странице (лаба 12).
 */
const PER_PAGE = 5;

/**
 * Превращает строку поиска в запрос для MATCH ... AGAINST (IN BOOLEAN MODE):
 * «бухар медресе» -> «+бухар* +медресе*». Операторы из пользовательского ввода
 * вырезаются (остаются только буквы и цифры), слова короче 3 символов InnoDB
 * FULLTEXT не индексирует, поэтому они пропускаются.
 */
function buildFulltextQuery(string $q): string
{
    $words = preg_split('/[^\p{L}\p{N}]+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $parts = [];
    foreach ($words as $word) {
        if (mb_strlen($word) >= 3) {
            $parts[] = '+' . $word . '*';
        }
    }
    return implode(' ', $parts);
}

/**
 * Общая часть WHERE для списка и для подсчёта (чтобы они не разъезжались).
 * Возвращает [строка WHERE, массив параметров].
 */
function buildPostsFilter(string $q, string $category): array
{
    $where  = ["p.status = 'published'"];
    $params = [];

    if ($category !== '') {
        $where[]  = 'c.slug = ?';
        $params[] = $category;
    }
    if ($q !== '') {
        $ft = buildFulltextQuery($q);
        if ($ft !== '') {
            // FULLTEXT-индекс ft_posts_search (title, content) из лабы 10
            $where[]  = 'MATCH(p.title, p.content) AGAINST (? IN BOOLEAN MODE)';
            $params[] = $ft;
        } else {
            // слишком короткий запрос (1–2 буквы): FULLTEXT его не найдёт, ищем через LIKE
            $where[]  = '(p.title LIKE ? OR p.content LIKE ?)';
            $like     = '%' . addcslashes($q, '%_\\') . '%';
            $params[] = $like;
            $params[] = $like;
        }
    }
    return [' WHERE ' . implode(' AND ', $where), $params];
}

/**
 * Привязка параметров с типами: LIMIT/OFFSET обязаны быть целыми числами,
 * а строкой '5' (как делает execute([...])) MySQL их не принимает.
 */
function bindAll(PDOStatement $stmt, array $params): void
{
    foreach (array_values($params) as $i => $value) {
        $stmt->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
}

/**
 * Сколько всего опубликованных записей под фильтром (для числа страниц).
 */
function getTotalPostsCount(string $q = '', string $category = ''): int
{
    [$where, $params] = buildPostsFilter($q, $category);
    $stmt = db()->prepare('SELECT COUNT(*) FROM posts p JOIN categories c ON c.id = p.category_id' . $where);
    bindAll($stmt, $params);
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

/**
 * Одна страница записей — ОДИН запрос: автор, категория и число комментариев
 * приезжают через JOIN (а не отдельными запросами на каждую запись — это был бы N+1).
 * Число комментариев — подзапрос с GROUP BY, присоединённый LEFT JOIN-ом.
 */
function getPostsWithMeta(int $page, string $q = '', string $category = ''): array
{
    [$where, $params] = buildPostsFilter($q, $category);
    $sql = 'SELECT p.id, p.user_id, p.title, p.content, DATE(p.created_at) AS date,
                   u.username AS author_name,
                   c.slug AS category, c.name AS category_name,
                   COALESCE(cc.cnt, 0) AS comments_count
            FROM posts p
            JOIN categories c ON c.id = p.category_id
            LEFT JOIN users u ON u.id = p.user_id
            LEFT JOIN (SELECT post_id, COUNT(*) AS cnt
                       FROM comments WHERE status = \'visible\'
                       GROUP BY post_id) cc ON cc.post_id = p.id'
         . $where . '
            ORDER BY p.created_at DESC, p.id DESC
            LIMIT ? OFFSET ?';
    $params[] = PER_PAGE;
    $params[] = max(0, ($page - 1) * PER_PAGE);

    $stmt = db()->prepare($sql);
    bindAll($stmt, $params);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Для сайдбара: сколько опубликованных записей в каждой категории.
 * LEFT JOIN сохраняет и пустые категории (счётчик 0); группируем по c.id.
 */
function getCategoryCounts(): array
{
    return db()->query(
        "SELECT c.slug, c.name, COUNT(p.id) AS cnt
         FROM categories c
         LEFT JOIN posts p ON p.category_id = c.id AND p.status = 'published'
         GROUP BY c.id, c.name, c.slug
         ORDER BY c.name"
    )->fetchAll();
}

/**
 * Для сайдбара: последние комментарии вместе с названием записи (JOIN).
 */
function getRecentComments(int $limit = 5): array
{
    $stmt = db()->prepare(
        "SELECT cm.content, cm.created_at, p.id AS post_id, p.title, u.username
         FROM comments cm
         JOIN posts p ON p.id = cm.post_id
         LEFT JOIN users u ON u.id = cm.user_id
         WHERE cm.status = 'visible' AND p.status = 'published'
         ORDER BY cm.created_at DESC, cm.id DESC
         LIMIT ?"
    );
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Номера страниц для пагинации: 1 … 4 5 [6] 7 8 … 24 (null = многоточие).
 */
function paginationWindow(int $current, int $total, int $radius = 2): array
{
    $pages = [];
    for ($i = 1; $i <= $total; $i++) {
        if ($i === 1 || $i === $total || abs($i - $current) <= $radius) {
            $pages[] = $i;
        } elseif (end($pages) !== null) {
            $pages[] = null;
        }
    }
    return $pages;
}

/**
 * Ссылка на страницу с сохранением поиска и категории (http_build_query
 * сама экранирует значения для URL).
 */
function pageUrl(string $base, int $page, string $q, string $category): string
{
    $query = [];
    if ($q !== '')        { $query['q'] = $q; }
    if ($category !== '') { $query['category'] = $category; }
    if ($page > 1)        { $query['page'] = $page; }
    return $base . ($query ? '?' . http_build_query($query) : '');
}

/**
 * Политика чтения черновиков (замечание MAN-01).
 * Читать запись можно, если она опубликована, или если читатель — её автор,
 * или администратор. Это отдельная проверка от canModify(): право ЧИТАТЬ
 * черновик и право МЕНЯТЬ запись совпадают по кругу лиц, но проверяются
 * в разных местах (список, просмотр) и не должны зависеть друг от друга.
 */
function isAdmin(): bool
{
    return isLoggedIn() && ($_SESSION['role'] ?? '') === 'admin';
}

function canViewPost(array $post): bool
{
    if (($post['status'] ?? '') === 'published') {
        return true;
    }
    if (isAdmin()) {
        return true;
    }
    return isLoggedIn() && $post['user_id'] !== null && (int) $post['user_id'] === currentUserId();
}

/**
 * Условие WHERE для списков с той же политикой, что и canViewPost():
 * гость видит только published, автор — ещё и свои черновики, админ — всё.
 * Возвращает [фрагмент SQL, параметры].
 */
function visiblePostsWhere(): array
{
    if (isAdmin()) {
        return ['1 = 1', []];
    }
    if (isLoggedIn()) {
        return ["(p.status = 'published' OR p.user_id = ?)", [currentUserId()]];
    }
    return ["p.status = 'published'", []];
}

/**
 * Список записей постранично для posts/index.php.
 * Черновики попадают в список только по политике visiblePostsWhere().
 */
function getAllPostsPage(int $page, int $perPage): array
{
    [$where, $params] = visiblePostsWhere();
    $stmt = db()->prepare(
        "SELECT p.id, p.user_id, p.title, p.content, p.status, p.created_at, c.name AS category_name
         FROM posts p JOIN categories c ON c.id = p.category_id
         WHERE $where
         ORDER BY p.created_at DESC, p.id DESC
         LIMIT ? OFFSET ?"
    );
    $i = 1;
    foreach ($params as $value) {
        $stmt->bindValue($i++, $value, PDO::PARAM_INT);
    }
    $stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
    $stmt->bindValue($i, max(0, ($page - 1) * $perPage), PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Количество записей для пагинации — с тем же фильтром, что и список.
 */
function getAllPostsCount(): int
{
    [$where, $params] = visiblePostsWhere();
    $stmt = db()->prepare("SELECT COUNT(*) FROM posts p WHERE $where");
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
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
        'SELECT p.id, p.user_id, p.title, p.content, p.status, p.created_at, p.updated_at,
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
 * CREATE: INSERT. Категория ищется по slug прямо в INSERT ... SELECT.
 * Автор — вошедший пользователь ($userId).
 * Возвращает id новой записи или 0, если такой категории нет.
 */
function addPost(string $title, string $content, string $categorySlug, int $userId, string $status = 'published'): int
{
    $stmt = db()->prepare(
        'INSERT INTO posts (title, content, category_id, user_id, status)
         SELECT ?, ?, id, ?, ? FROM categories WHERE slug = ?'
    );
    $stmt->execute([$title, $content, $userId, $status, $categorySlug]);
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


/* ============================================================
   Лаба 14: пользователи, сессии, CSRF
   ============================================================ */

/**
 * Пользователь по e-mail. Запрос подготовленный: ' OR 1=1 -- в поле e-mail
 * остаётся просто текстом и никого не находит.
 */
function findUserByEmail(string $email): ?array
{
    $stmt = db()->prepare('SELECT id, username, email, password_hash, role FROM users WHERE email = ?');
    $stmt->execute([$email]);
    return $stmt->fetch() ?: null;
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function currentUserId(): ?int
{
    return isLoggedIn() ? (int) $_SESSION['user_id'] : null;
}

function currentUsername(): string
{
    return (string) ($_SESSION['username'] ?? '');
}

/**
 * Менять запись может её автор или администратор.
 */
function canModify(?int $ownerId): bool
{
    if (!isLoggedIn()) {
        return false;
    }
    return ($_SESSION['role'] ?? '') === 'admin' || ($ownerId !== null && $ownerId === currentUserId());
}

function require_login(): void
{
    if (!isLoggedIn()) {
        setFlash('Войдите, чтобы выполнить это действие.', 'error');
        header('Location: /users/login.php');
        exit;
    }
}

/**
 * CSRF-токен: случайная строка в сессии, дублируется в скрытом поле каждой POST-формы.
 * Чужой сайт не знает токен, поэтому подделать POST от имени пользователя не сможет.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $sent   = $_POST['csrf_token'] ?? '';
    $stored = $_SESSION['csrf_token'] ?? '';
    return is_string($sent) && $stored !== '' && hash_equals($stored, $sent);
}

/**
 * Вызывается в начале обработки любого POST: без верного токена — 403 и выход.
 */
function require_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'CSRF-проверка не пройдена.';
        exit;
    }
}
