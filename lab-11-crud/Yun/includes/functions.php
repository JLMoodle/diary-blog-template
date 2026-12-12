
<?php

require_once __DIR__ . '/db.php';

// Безопасный вывод данных
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Получение всех записей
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

// Получение одной записи
function getPost(int $id): ?array {
    $stmt = db()->prepare(
        'SELECT * FROM posts WHERE id = ?'
    );

    $stmt->execute([$id]);

    $post = $stmt->fetch();

    return $post ?: null;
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

// Получение ID категории
function getCategoryId(string $slug): ?int {
    $stmt = db()->prepare(
        'SELECT id FROM categories WHERE slug = ?'
    );

    $stmt->execute([$slug]);

    $id = $stmt->fetchColumn();

    return $id === false ? null : (int) $id;
}

// CREATE — добавление записи
function addPost(array $post): int {
    $categoryId = getCategoryId($post['category']);
    $slug = 'post-' . bin2hex(random_bytes(8));

    $stmt = db()->prepare(
        'INSERT INTO posts
        (title, content, category, category_id, slug, status)
        VALUES (?, ?, ?, ?, ?, ?)'
    );

    $stmt->execute([
        $post['title'],
        $post['content'],
        $post['category'],
        $categoryId,
        $slug,
        'published'
    ]);

    return (int) db()->lastInsertId();
}

// UPDATE — редактирование записи
function updatePost(int $id, array $post): void {
    $categoryId = getCategoryId($post['category']);

    $stmt = db()->prepare(
        'UPDATE posts
         SET title = ?, content = ?,
             category = ?, category_id = ?
         WHERE id = ?'
    );

    $stmt->execute([
        $post['title'],
        $post['content'],
        $post['category'],
        $categoryId,
        $id
    ]);
}

// DELETE — удаление записи
function deletePost(int $id): void {
    $stmt = db()->prepare(
        'DELETE FROM posts WHERE id = ?'
    );

    $stmt->execute([$id]);
}

// Проверка ID записи
function getPostId($value): int {
    if (!is_string($value) && !is_int($value)) {
        return 0;
    }

    return (int) filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
}

// Получение значения формы
function formValue($value): string {
    return is_string($value) ? trim($value) : '';
}

// Серверная валидация
function validatePost(array $post): array {
    $errors = [];

    if (mb_strlen($post['title']) < 3) {
        $errors['title'] =
            'Заголовок должен содержать минимум 3 символа.';
    } elseif (mb_strlen($post['title']) > 200) {
        $errors['title'] =
            'Заголовок не должен превышать 200 символов.';
    }

    if (mb_strlen($post['content']) < 20) {
        $errors['content'] =
            'Текст должен содержать минимум 20 символов.';
    }

    if (!array_key_exists(
        $post['category'], getCategories()
    )) {
        $errors['category'] =
            'Выберите допустимую категорию.';
    }

    return $errors;
}
