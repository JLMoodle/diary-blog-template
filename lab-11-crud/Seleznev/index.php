<?php

require __DIR__ . '/includes/functions.php';

// Получаем поисковый запрос и выбранную категорию
$q = isset($_GET['q']) && is_string($_GET['q'])
    ? trim($_GET['q'])
    : '';

$categorySlug = isset($_GET['category']) && is_string($_GET['category'])
    ? trim($_GET['category'])
    : '';

$categories = getCategories();

// Формируем условия поиска
$conditions = [];
$params = [];

if ($q !== '') {
    $conditions[] = '(title LIKE ? OR content LIKE ?)';

    $like = '%' . $q . '%';

    $params[] = $like;
    $params[] = $like;
}

if ($categorySlug !== '') {
    $conditions[] = 'category_id = (
        SELECT id FROM categories
        WHERE slug = ?
        LIMIT 1
    )';

    $params[] = $categorySlug;
}

// Получаем публикации с учётом выбранных фильтров
$sql = 'SELECT * FROM posts';

if (!empty($conditions)) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

$sql .= ' ORDER BY created_at DESC, id DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);

$posts = $stmt->fetchAll();

$pageTitle = 'Главная';
require __DIR__ . '/includes/header.php';

?>
<main class="layout">
  <section class="posts">
    <h2>Последние записи</h2>
    <p>
        <a class="btn" href="/posts/add.php">Новая запись</a>
        <a class="btn" href="/posts/index.php">Все записи</a>
    </p>
    <form action="/index.php" method="get">
      <div class="frm-row">
        <input
            type="text"
            name="q"
            value="<?= e($q) ?>"
            placeholder="Поиск по записям..."
        >
        <?php if ($categorySlug !== ''): ?>
            <input
                type="hidden"
                name="category"
                value="<?= e($categorySlug) ?>"
            >
        <?php endif; ?>
        <button type="submit">Поиск</button>
      </div>
    </form>

    <?php if (count($posts) === 0): ?>
      <p class="empty">Записей не найдено.</p>
    <?php endif; ?>

    <?php foreach ($posts as $post): ?>
      <article class="post">
        <h3><?= e($post['title']) ?></h3>
        <time datetime="<?= e($post['created_at']) ?>">
          <?= e($post['created_at']) ?>
        </time>
        <p><?= e($post['content']) ?></p>
        <p>
            <strong>Статус:</strong>
            <?= $post['status'] === 'draft' ? 'Черновик' : 'Опубликована' ?>
        </p>

        <p>
            <a href="/posts/view.php?id=<?= (int) $post['id'] ?>">
                Читать
            </a>
            ·
            <a href="/posts/edit.php?id=<?= (int) $post['id'] ?>">
                Изменить
            </a>
            ·
            <a href="/posts/delete.php?id=<?= (int) $post['id'] ?>">
                Удалить
            </a>
        </p>
      </article>
    <?php endforeach; ?>
  </section>

  <aside>
    <h2>Категории</h2>

    <ul>
        <?php foreach ($categories as $category): ?>
            <li>
                <a href="/index.php?category=<?= rawurlencode($category['slug']) ?>">
                    <?= e($category['name']) ?>
                </a>
            </li>
        <?php endforeach; ?>

        <li>
            <a href="/index.php">Все категории</a>
        </li>
    </ul>
  </aside>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>