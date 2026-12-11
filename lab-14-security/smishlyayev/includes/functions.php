<?php
require_once __DIR__ . '/db.php';
session_name('diary14');
session_start([
    'use_strict_mode' => 1, 'cookie_httponly' => true, 'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') verify_csrf();
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function field(array $source, string $key): string {
    return isset($source[$key]) && is_string($source[$key]) ? trim($source[$key]) : '';
}
function query(string $sql, array $params = []): PDOStatement {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
function categories(): array {
    return query('SELECT id, name, slug FROM categories ORDER BY id')->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
}
function page(string $title, bool $showHomeLink = true): void { ?>
<!doctype html><html lang="ru"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · Мой дневник</title><link rel="stylesheet" href="../css/style.css"><?php
foreach (['wallpaper.jpg','wallpaper.png','wallpaper.webp'] as $image) {
    if (is_file(__DIR__ . '/../assets/' . $image)) {
        echo '<style>:root{--photo:url("../assets/' . $image . '")}</style>';
        break;
    }
}
?><body>
<?php if ($showHomeLink): ?><header class="top"><a href="../posts/index.php">Мой дневник</a></header><?php endif; ?>
<?php }
function postById(): array {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $post = $id ? query('SELECT p.*, u.username AS author_name, c.name AS category_name
        FROM posts p LEFT JOIN users u ON u.id = p.user_id
        LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = ?', [$id])->fetch() : false;
    if (!$post || ($post['status'] !== 'published' && !ownsPost($post))) { http_response_code(404); page('Запись не найдена'); echo '<main class="sheet"><h1>Запись не найдена</h1><a href="index.php">На рабочий стол</a></main>'; exit; }
    return $post;
}
function csrf_field(): void {
    echo '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}
function verify_csrf(): void {
    if (!hash_equals($_SESSION['csrf_token'], field($_POST, 'csrf_token'))) {
        http_response_code(403);
        exit('Обновите форму и попробуйте снова.');
    }
}
function ownsPost(array $post): bool {
    return isset($_SESSION['user_id']) && $_SESSION['user_id'] === (int)$post['user_id'];
}
function requireLogin(): void {
    if (!isset($_SESSION['user_id'])) redirectTo('../users/login.php');
}
function requireOwner(array $post): void {
    if (!ownsPost($post)) {
        http_response_code(403);
        exit('Изменять эту запись может только её автор.');
    }
}
function redirectTo(string $location): void { header('Location: ' . $location, true, 303); exit; }
