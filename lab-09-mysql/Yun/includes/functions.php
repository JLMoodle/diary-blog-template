
<?php

require_once __DIR__ . '/db.php';

// Безопасный вывод данных
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Получение записей из базы данных
function getPosts(): array {
    $stmt = db()->query(
        'SELECT * FROM posts ORDER BY created_at DESC'
    );

    $posts = $stmt->fetchAll();

    foreach ($posts as &$post) {
        $post['date'] = $post['created_at'];
        $post['author'] = 'Yun';
    }

    unset($post);

    return $posts;
}

// Список категорий
function getCategories(): array {
    return [
        'study' => 'Учёба',
        'hobby' => 'Хобби',
        'technology' => 'Технологии',
        'life' => 'Личная жизнь'
    ];
}

// Добавление записи в базу данных
function addPost(array $post): void {
    $sql = 'INSERT INTO posts (title, content, category)
            VALUES (:title, :content, :category)';

    $stmt = db()->prepare($sql);

    $stmt->execute([
        'title' => $post['title'],
        'content' => $post['content'],
        'category' => $post['category']
    ]);
}
