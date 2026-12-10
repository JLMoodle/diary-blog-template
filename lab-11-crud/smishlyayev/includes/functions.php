<?php
require_once __DIR__ . '/db.php';
session_start();
$_SESSION['token'] ??= bin2hex(random_bytes(32));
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
function page(string $title): void { ?>
<!doctype html><html lang="ru"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · Мой дневник</title><link rel="stylesheet" href="../css/style.css"><?php
foreach (['wallpaper.jpg','wallpaper.png','wallpaper.webp'] as $image) {
    if (is_file(__DIR__ . '/../assets/' . $image)) {
        echo '<style>:root{--photo:url("../assets/' . $image . '")}</style>';
        break;
    }
}
?><body>
<header class="top"><a href="index.php">Мой дневник</a></header>
<?php }
function postById(): array {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $post = $id ? query('SELECT * FROM posts WHERE id = ?', [$id])->fetch() : false;
    if (!$post) { http_response_code(404); page('Запись не найдена'); echo '<main class="sheet"><h1>Запись не найдена</h1><a href="index.php">На рабочий стол</a></main>'; exit; }
    return $post;
}
function verifyForm(): void {
    if (!hash_equals($_SESSION['token'], field($_POST,'token'))) { http_response_code(403); exit('Обновите форму и попробуйте снова.'); }
}
function redirectTo(string $location): void { header('Location: ' . $location, true, 303); exit; }
