<?php
session_start();
require_once __DIR__ . '/db.php'; // Подключаем PDO

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function getCategories(): array {
    $stmt = db()->query('SELECT * FROM categories ORDER BY id ASC');
    $result = $stmt->fetchAll();
    // Преобразуем в формат ['study' => 'Учёба', ...]
    $categories = [];
    foreach ($result as $row) {
        $categories[$row['id']] = $row['name'];
    }
    return $categories;
}

function getPosts(): array {
    $stmt = db()->query('SELECT * FROM posts ORDER BY created_at DESC');
    return $stmt->fetchAll();
}