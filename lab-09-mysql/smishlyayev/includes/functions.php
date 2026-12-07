<?php
require_once __DIR__ . '/db.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function getPosts(): array
{
    $rows = db()->query('SELECT * FROM posts ORDER BY created_at DESC')->fetchAll();
    foreach ($rows as &$post) {
        $post['date'] = substr($post['created_at'], 0, 10);
    }
    return $rows;
}

function inputText(array $fields, string $key): string
{
    $value = $fields[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function hasMinLength(string $text, int $minimum): bool
{
    return preg_match('/^.{'. $minimum . '}/us', $text) === 1;
}
