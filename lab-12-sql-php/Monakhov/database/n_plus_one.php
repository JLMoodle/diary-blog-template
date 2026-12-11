<?php
/**
 * database/n_plus_one.php — учебный CLI-скрипт (лаба 12): сравнение N+1 и JOIN.
 * Запуск из папки проекта:  php database/n_plus_one.php
 * Считает, сколько SQL-запросов нужно, чтобы вывести одну страницу записей
 * с автором, категорией и числом комментариев.
 */

require __DIR__ . '/../includes/functions.php';

$page = 1;

// --- Плохо: N+1. Один запрос за списком записей + по 3 запроса на каждую запись ---
$before = dbQueryCount();
$posts  = db()->query(
    'SELECT id, title, user_id, category_id FROM posts
     WHERE status = \'published\' ORDER BY created_at DESC, id DESC LIMIT ' . PER_PAGE
)->fetchAll();

foreach ($posts as &$post) {
    $stmt = db()->prepare('SELECT username FROM users WHERE id = ?');
    $stmt->execute([$post['user_id']]);
    $post['author'] = $stmt->fetchColumn();

    $stmt = db()->prepare('SELECT name FROM categories WHERE id = ?');
    $stmt->execute([$post['category_id']]);
    $post['category'] = $stmt->fetchColumn();

    $stmt = db()->prepare('SELECT COUNT(*) FROM comments WHERE post_id = ?');
    $stmt->execute([$post['id']]);
    $post['comments'] = $stmt->fetchColumn();
}
unset($post);
$naive = dbQueryCount() - $before;

// --- Хорошо: один JOIN-запрос (функция сайта) ---
$before = dbQueryCount();
$joined = getPostsWithMeta($page);
$fixed  = dbQueryCount() - $before;

echo 'Записей на странице: ' . PER_PAGE . PHP_EOL;
echo 'N+1 (цикл с запросами):  ' . $naive . ' SQL-запросов' . PHP_EOL;
echo 'JOIN + GROUP BY:         ' . $fixed . ' SQL-запрос' . PHP_EOL;
echo 'Первая запись в обоих случаях: «' . $posts[0]['title'] . '» / «' . $joined[0]['title'] . '», '
   . 'комментариев ' . $posts[0]['comments'] . ' / ' . $joined[0]['comments_count'] . PHP_EOL;
