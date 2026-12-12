<?php
/**
 * includes/functions.php — вспомогательные функции (лабы 7–11).
 */

// Базовый URL лабы: работает при любом расположении папки внутри DocumentRoot.
if (!defined('BASE_URL')) {
    $docRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/\\'));
    $labDir  = str_replace('\\', '/', dirname(__DIR__));
    define('BASE_URL', rtrim(substr($labDir, strlen($docRoot)), '/') . '/');
}
ob_start(); // буфер вывода: header('Location') работает после подключения шапки


require_once __DIR__ . '/db.php';

/**
 * Экранирование вывода: спецсимволы превращаются в HTML-сущности.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Записи вниз по дате. В лабе 12 заменится JOIN'ом с автором и категорией.
 */
function getPosts(): array
{
    $stmt = db()->query('SELECT * FROM posts ORDER BY created_at DESC');
    return $stmt->fetchAll();
}

/**
 * Одна запись по id. Вернёт null, если такой нет (для 404 на view).
 */
function getPost(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    $post = $stmt->fetch();
    return $post ?: null;
}

/**
 * Читает id из query-строки: только целое число > 0, иначе 0.
 * "abc", "-5", "1.5", "0" и отсутствие параметра дают 0 (такой записи нет).
 */
function postIdFromQuery(): int
{
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false || $id === null ? 0 : $id;
}

/**
 * Честная страница 404: статус ставится до вывода HTML, затем exit.
 * Вызывается ДО любых изменений данных (UPDATE/DELETE) и для GET, и для POST.
 */
function abortNotFound(): never
{
    http_response_code(404);
    $pageTitle = 'Не найдено';
    require __DIR__ . '/header.php';
    echo '<main class="layout"><section><h2>Запись не найдена</h2>';
    echo '<p><a href="' . BASE_URL . 'posts/index.php">К списку записей</a></p></section></main>';
    require __DIR__ . '/footer.php';
    exit;
}
