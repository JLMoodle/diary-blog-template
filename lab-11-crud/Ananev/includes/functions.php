<?php
session_start();
require_once __DIR__ . '/db.php';

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function getCategories(): array {
    // Возвращаем категории из базы
    $stmt = db()->query('SELECT * FROM categories ORDER BY name ASC');
    return $stmt->fetchAll();
}

function getPosts(): array {
    $stmt = db()->query('SELECT * FROM posts ORDER BY created_at DESC');
    return $stmt->fetchAll();
}