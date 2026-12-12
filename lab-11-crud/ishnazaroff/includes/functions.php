<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function getPosts(): array {
    $stmt = db()->query('SELECT * FROM posts ORDER BY created_at DESC, id DESC');
    return $stmt->fetchAll();
}

function getPostById(int $id): ?array {
    if ($id <= 0) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function validatePostInput(string $title, string $content): array {
    $errors = [];
    if (mb_strlen(trim($title), 'UTF-8') < 3) {
        $errors[] = 'Заголовок должен содержать минимум 3 символа.';
    }
    if (mb_strlen(trim($content), 'UTF-8') < 20) {
        $errors[] = 'Текст записи должен содержать минимум 20 символов.';
    }
    return $errors;
}

function createPost(string $title, string $content): int {
    $pdo = db();
    $stmt = $pdo->prepare('INSERT INTO posts (title, content, created_at) VALUES (?, ?, NOW())');
    $stmt->execute([trim($title), trim($content)]);
    return (int)$pdo->lastInsertId();
}

function updatePost(int $id, string $title, string $content): bool {
    $stmt = db()->prepare('UPDATE posts SET title = ?, content = ? WHERE id = ?');
    return $stmt->execute([trim($title), trim($content), $id]);
}

function deletePost(int $id): bool {
    $stmt = db()->prepare('DELETE FROM posts WHERE id = ?');
    return $stmt->execute([$id]);
}
