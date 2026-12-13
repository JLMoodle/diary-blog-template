<?php

require __DIR__ . '/includes/functions.php';

// Получаем номер страницы
$page = isset($_GET['page']) && is_scalar($_GET['page'])
    ? max(1, (int) $_GET['page'])
    : 1;

// Получаем параметры поиска и категории
$q = isset($_GET['q']) && is_string($_GET['q'])
    ? trim($_GET['q'])
    : '';

$categorySlug = isset($_GET['category']) && is_string($_GET['category'])
    ? trim($_GET['category'])
    : '';

// Считаем общее количество публикаций
$total = getTotalPostsCount($q, $categorySlug);

// Вычисляем количество страниц
$pages = max(1, (int) ceil($total / POSTS_PER_PAGE));

// Не позволяем открыть страницу за пределами пагинации
$page = min($page, $pages);

// Получаем публикации с авторами и категориями
$posts = getPostsWithMeta($page, $q, $categorySlug);
// Получаем текущего пользователя
$currentUser = currentUser();

// Добавляем признак доступности управления каждой публикацией
foreach ($posts as &$post) {
    $post['can_manage'] = canManagePost($post, $currentUser);
}

unset($post);

// Получаем статистику категорий
$categoryCounts = getCategoryCounts();

// Получаем последние комментарии
$recentComments = getRecentComments(5);

// Формируем ссылки пагинации с сохранением фильтров
$pageUrl = static function (int $targetPage) use ($q, $categorySlug): string {
    $params = [
        'page' => $targetPage
    ];

    if ($q !== '') {
        $params['q'] = $q;
    }

    if ($categorySlug !== '') {
        $params['category'] = $categorySlug;
    }

    return 'index.php?' . http_build_query($params);
};

$pageTitle = 'Главная';
require __DIR__ . '/includes/header.php';

?>
<main class="layout">
  <section class="posts">
    <h2>Последние записи</h2>
    <p>
        <?php if (
            $currentUser !== null &&
            in_array($currentUser['role'], ['author', 'admin'], true)
        ): ?>
            <a class="btn" href="/posts/add.php">Новая запись</a>
        <?php endif; ?>

        <a class="btn" href="/posts/index.php">Все записи</a>
    </p>
    <form action="index.php" method="get">
        <div class="frm-row">

            <input
                type="text"
                id="search-input"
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
    <div id="posts">
    <?php if (count($posts) === 0): ?>
      <p class="empty">Записей не найдено.</p>
    <?php endif; ?>

    <?php foreach ($posts as $post): ?>

        <article class="post">

            <h3>
                <a href="posts/view.php?id=<?= (int) $post['id'] ?>">
                    <?= e($post['title']) ?>
                </a>
            </h3>

            <time datetime="<?= e($post['created_at']) ?>">
                <?= e($post['created_at']) ?>
            </time>

            <p>
                <?= e(mb_strimwidth(
                    $post['content'],
                    0,
                    200,
                    '…',
                    'UTF-8'
                )) ?>
            </p>

            <p>
                <strong>Категория:</strong>
                <?= e($post['category_name'] ?? 'Без категории') ?>
            </p>

            <p>
                <strong>Автор:</strong>
                <?= e($post['author_name'] ?? 'Автор не указан') ?>
            </p>

            <p>
                <strong>Комментарии:</strong>
                <?= (int) $post['comments_count'] ?>
            </p>

            <p>
                <a href="posts/view.php?id=<?= (int) $post['id'] ?>"
                    data-action="view"
                    data-id="<?= (int) $post['id'] ?>"
                >
                    Читать
                </a>

                <?php if ($post['can_manage']): ?>
                    ·
                    <a href="posts/edit.php?id=<?= (int) $post['id'] ?>"
                        data-action="edit"
                        data-id="<?= (int) $post['id'] ?>"
                    >
                        Изменить
                    </a>

                    ·
                    <a href="posts/delete.php?id=<?= (int) $post['id'] ?>"
                        data-action="delete"
                        data-id="<?= (int) $post['id'] ?>"
                    >
                        Удалить
                    </a>
                <?php endif; ?>
            </p>

        </article>

    <?php endforeach; ?>
    </div>
    <script type="application/json" id="posts-data"><?=
        json_encode(
            $posts,
            JSON_HEX_TAG |
            JSON_HEX_APOS |
            JSON_HEX_AMP |
            JSON_HEX_QUOT |
            JSON_UNESCAPED_UNICODE
        )
    ?></script>
    <?php if ($pages > 1): ?>

        <nav class="pagination">

            <?php if ($page > 1): ?>
                <a href="<?= e($pageUrl($page - 1)) ?>">
                    ‹ Назад
                </a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $pages; $i++): ?>

                <?php if ($i === $page): ?>

                    <span class="page">
                        <?= $i ?>
                    </span>

                <?php else: ?>

                    <a href="<?= e($pageUrl($i)) ?>">
                        <?= $i ?>
                    </a>

                <?php endif; ?>

            <?php endfor; ?>

            <?php if ($page < $pages): ?>
                <a href="<?= e($pageUrl($page + 1)) ?>">
                    Вперёд ›
                </a>
            <?php endif; ?>

        </nav>

    <?php endif; ?>
  </section>

    <aside>

        <h2>Категории</h2>

        <ul>

            <?php foreach ($categoryCounts as $category): ?>

                <li>
                    <a href="index.php?category=<?= rawurlencode($category['slug']) ?><?= $q !== '' ? '&amp;q=' . rawurlencode($q) : '' ?>">
                        <?= e($category['name']) ?>
                        (<?= (int) $category['cnt'] ?>)
                    </a>
                </li>

            <?php endforeach; ?>

            <li>
                <a href="index.php<?= $q !== '' ? '?q=' . rawurlencode($q) : '' ?>">
                    Все категории
                </a>
            </li>

        </ul>


        <h2 style="margin-top: 1.5rem">
            Последние комментарии
        </h2>

        <?php if (empty($recentComments)): ?>

            <p>Пока комментариев нет.</p>

        <?php else: ?>

            <ul>

                <?php foreach ($recentComments as $comment): ?>

                    <li>

                        <p>
                            <?= e(mb_strimwidth(
                                $comment['content'],
                                0,
                                100,
                                '…',
                                'UTF-8'
                            )) ?>
                        </p>

                        <small>
                            К записи:
                            <strong><?= e($comment['post_title']) ?></strong>
                        </small>

                        <br>

                        <small>
                            <?= e($comment['created_at']) ?>
                        </small>

                    </li>

                <?php endforeach; ?>

            </ul>

        <?php endif; ?>

    </aside>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>