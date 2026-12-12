<?php
/**
 * database/benchmark.php — замеры «до/после» индексов лабы 12 (EXPLAIN + время).
 *
 * Запуск из папки лабы:   php database/benchmark.php [число_записей]
 * Доступы берутся из .env или переменных окружения DB_HOST/DB_USER/DB_PASS.
 *
 * Скрипт создаёт ОТДЕЛЬНУЮ базу diary_bench (рабочая diary_db не трогается),
 * наполняет её записями, измеряет запросы главной в состоянии «до»
 * (индексы лабы 10) и «после» (+ составные индексы лабы 12), затем удаляет базу.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/env.php';

$rows = max(1000, (int) ($argv[1] ?? 200000));
$runs = 30;

$pdo = new PDO(
    sprintf('mysql:host=%s;charset=utf8mb4', getenv('DB_HOST') ?: '127.0.0.1'),
    getenv('DB_USER') ?: 'root',
    getenv('DB_PASS') ?: '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$pdo->exec('DROP DATABASE IF EXISTS diary_bench');
$pdo->exec('CREATE DATABASE diary_bench CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$pdo->exec('USE diary_bench');

// Структура как после лабы 10 (без внешних ключей, но с теми же индексами)
$pdo->exec('CREATE TABLE users (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL UNIQUE) ENGINE=InnoDB');
$pdo->exec('CREATE TABLE categories (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, slug VARCHAR(100) NOT NULL UNIQUE) ENGINE=InnoDB');
$pdo->exec("CREATE TABLE posts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    user_id INT UNSIGNED NULL,
    category_id INT UNSIGNED NULL,
    status ENUM('draft','published') NOT NULL DEFAULT 'published',
    INDEX fk_posts_user (user_id),
    INDEX fk_posts_category (category_id),
    INDEX idx_posts_created (created_at),
    FULLTEXT INDEX ft_posts_search (title, content)
) ENGINE=InnoDB");

$pdo->exec("INSERT INTO users (username) VALUES ('aliev'), ('guest')");
$pdo->exec("INSERT INTO categories (name, slug) VALUES ('Учёба','study'),('Хобби','hobby'),('Технологии','tech'),('Жизнь','life')");

// Генерация записей рекурсивным CTE: 4 категории, ~5% черновиков, даты за ~3 года
$pdo->exec('SET SESSION cte_max_recursion_depth = ' . ($rows + 10));
$words = ['сервер', 'запрос', 'индекс', 'таблица', 'диплом', 'теннис', 'проект', 'лекция', 'сессия', 'код'];
$wordSql = "ELT(1 + (n % 10), '" . implode("','", $words) . "')";
$pdo->exec(
    "INSERT INTO posts (title, content, created_at, user_id, category_id, status)
     WITH RECURSIVE seq(n) AS (SELECT 1 UNION ALL SELECT n + 1 FROM seq WHERE n < $rows)
     SELECT CONCAT('Запись ', n, ' ', $wordSql),
            CONCAT('Текст записи номер ', n, ' про ', $wordSql, ' и ', ELT(1 + ((n DIV 7) % 10), '" . implode("','", $words) . "')),
            TIMESTAMP('2024-01-01 00:00:00') + INTERVAL (n * 7919) % 94608000 SECOND,
            1 + (n % 2),
            1 + (n % 4),
            IF(n % 20 = 0, 'draft', 'published')
     FROM seq"
);
// Редкое слово в двух записях: на нём видна разница LIKE и FULLTEXT
$pdo->exec("UPDATE posts SET content = CONCAT(content, ' редкослово') WHERE id IN (1000, 150000)");
$pdo->query('ANALYZE TABLE posts, categories, users')->fetchAll();

$queries = [
    'Главная, страница 1' =>
        ["SELECT p.id, p.title, p.created_at, u.username, c.name
          FROM posts p
          LEFT JOIN users u ON u.id = p.user_id
          LEFT JOIN categories c ON c.id = p.category_id
          WHERE p.status = 'published'
          ORDER BY p.created_at DESC, p.id DESC LIMIT 5 OFFSET 0", []],
    'Главная, глубокая страница (OFFSET 100000)' =>
        ["SELECT p.id, p.title, p.created_at, u.username, c.name
          FROM posts p
          LEFT JOIN users u ON u.id = p.user_id
          LEFT JOIN categories c ON c.id = p.category_id
          WHERE p.status = 'published'
          ORDER BY p.created_at DESC, p.id DESC LIMIT 5 OFFSET 100000", []],
    'Категория «tech», страница 1' =>
        ["SELECT p.id, p.title, p.created_at, u.username, c.name
          FROM posts p
          LEFT JOIN users u ON u.id = p.user_id
          LEFT JOIN categories c ON c.id = p.category_id
          WHERE p.status = 'published' AND c.slug = ?
          ORDER BY p.created_at DESC, p.id DESC LIMIT 5 OFFSET 0", ['tech']],
    'COUNT(*) для пагинации' =>
        ["SELECT COUNT(*) FROM posts p LEFT JOIN categories c ON c.id = p.category_id
          WHERE p.status = 'published' AND c.slug = ?", ['tech']],
    'Счётчики категорий (GROUP BY)' =>
        ["SELECT c.id, c.name, COUNT(p.id) AS cnt FROM categories c
          LEFT JOIN posts p ON p.category_id = c.id AND p.status = 'published'
          GROUP BY c.id, c.name", []],
    'Поиск: LIKE %слово%' =>
        ["SELECT p.id FROM posts p WHERE p.status = 'published' AND (p.title LIKE ? OR p.content LIKE ?)
          ORDER BY p.created_at DESC LIMIT 5", ['%редкослово%', '%редкослово%']],
    'Поиск: FULLTEXT MATCH' =>
        ["SELECT p.id FROM posts p WHERE p.status = 'published'
          AND MATCH(p.title, p.content) AGAINST (? IN NATURAL LANGUAGE MODE)
          ORDER BY p.created_at DESC LIMIT 5", ['редкослово']],
];

/** Возвращает [type, key, rows] первой строки EXPLAIN для таблицы posts. */
function explainPosts(PDO $pdo, string $sql, array $params): array
{
    $stmt = $pdo->prepare('EXPLAIN ' . $sql);
    $stmt->execute($params);
    $plan = $stmt->fetchAll();

    foreach ($plan as $row) {
        if (in_array($row['table'] ?? '', ['p', 'posts'], true)) {
            return [$row['type'] ?? '-', $row['key'] ?? '—', (string) ($row['rows'] ?? '?')];
        }
    }
    $row = $plan[0] ?? [];
    return [$row['type'] ?? '-', $row['key'] ?? '—', (string) ($row['rows'] ?? '?')];
}

/** Среднее время запроса в миллисекундах. */
function timeIt(PDO $pdo, string $sql, array $params, int $runs): float
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params); // прогрев
    $stmt->fetchAll();

    $start = hrtime(true);
    for ($i = 0; $i < $runs; $i++) {
        $stmt->execute($params);
        $stmt->fetchAll();
    }
    return (hrtime(true) - $start) / 1e6 / $runs;
}

function measure(PDO $pdo, array $queries, int $runs): array
{
    $result = [];
    foreach ($queries as $name => [$sql, $params]) {
        [$type, $key, $rows] = explainPosts($pdo, $sql, $params);
        $result[$name] = ['type' => $type, 'key' => $key, 'rows' => $rows, 'ms' => timeIt($pdo, $sql, $params, $runs)];
    }
    return $result;
}

$before = measure($pdo, $queries, $runs);

$pdo->exec('ALTER TABLE posts ADD INDEX idx_posts_status_created (status, created_at)');
$pdo->exec('ALTER TABLE posts ADD INDEX idx_posts_cat_status_created (category_id, status, created_at)');
$pdo->query('ANALYZE TABLE posts')->fetchAll();

$after = measure($pdo, $queries, $runs);

printf("Записей в таблице posts: %d, прогонов на запрос: %d\n\n", $rows, $runs);
echo "| Запрос | до: type | до: key | до: rows | до: мс | после: type | после: key | после: rows | после: мс |\n";
echo "|---|---|---|---|---|---|---|---|---|\n";
foreach ($queries as $name => $_) {
    $b = $before[$name];
    $a = $after[$name];
    printf(
        "| %s | %s | %s | %s | %.2f | %s | %s | %s | %.2f |\n",
        $name, $b['type'], $b['key'], $b['rows'], $b['ms'], $a['type'], $a['key'], $a['rows'], $a['ms']
    );
}

$pdo->exec('DROP DATABASE diary_bench');
