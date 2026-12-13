<?php
require_once __DIR__ . '/db.php';
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function getCategories(): array
{
    $stmt = db()->query(
        'SELECT id, name, slug FROM categories ORDER BY name ASC'
    );

    return $stmt->fetchAll();
}

function getPosts(): array
{
    $stmt = db()->query(
        'SELECT * FROM posts ORDER BY created_at DESC'
    );

    return $stmt->fetchAll();
}
/**
 * Получение одной публикации по ID.
 */
function getPost(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT * FROM posts WHERE id = ? LIMIT 1'
    );

    $stmt->execute([$id]);

    $post = $stmt->fetch();

    return $post ?: null;
}
/**
 * Преобразование заголовка в URL-адрес.
 */
function slugify(string $text): string
{
    $translit = [
        'а' => 'a', 'б' => 'b', 'в' => 'v',
        'г' => 'g', 'д' => 'd', 'е' => 'e',
        'ё' => 'yo', 'ж' => 'zh', 'з' => 'z',
        'и' => 'i', 'й' => 'y', 'к' => 'k',
        'л' => 'l', 'м' => 'm', 'н' => 'n',
        'о' => 'o', 'п' => 'p', 'р' => 'r',
        'с' => 's', 'т' => 't', 'у' => 'u',
        'ф' => 'f', 'х' => 'kh', 'ц' => 'ts',
        'ч' => 'ch', 'ш' => 'sh', 'щ' => 'shch',
        'ъ' => '', 'ы' => 'y', 'ь' => '',
        'э' => 'e', 'ю' => 'yu', 'я' => 'ya'
    ];

    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = strtr($text, $translit);

    $slug = preg_replace('/[^a-z0-9]+/', '-', $text);
    $slug = trim($slug ?? '', '-');

    return $slug !== '' ? substr($slug, 0, 170) : 'post';
}
/**
 * Создание уникального slug с проверкой базы данных.
 */
function generateUniqueSlug(string $title, ?int $excludeId = null): string
{
    $baseSlug = slugify($title);
    $slug = $baseSlug;
    $counter = 2;

    while (true) {
        $sql = 'SELECT 1 FROM posts WHERE slug = ?';
        $params = [$slug];

        if ($excludeId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeId;
        }

        $stmt = db()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        if (!$stmt->fetchColumn()) {
            return $slug;
        }

        $slug = $baseSlug . '-' . $counter;
        $counter++;
    }
}