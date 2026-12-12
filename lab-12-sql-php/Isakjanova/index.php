<?php
require __DIR__ . '/includes/functions.php';

$pageTitle = 'Главная';

$page = max(1, (int)($_GET['page'] ?? 1));
$q = trim($_GET['q'] ?? '');
$categorySlug = trim($_GET['category'] ?? '');

$posts = getPostsWithMeta($page, $q, $categorySlug);

$total = getTotalPostsCount($q, $categorySlug);
$pages = max(1, (int)ceil($total / POSTS_PER_PAGE));

$categoryCounts = getCategoryCounts();
$recentComments = getRecentComments();

$queryParams = [];

if ($q !== '') {
    $queryParams['q'] = $q;
}

if ($categorySlug !== '') {
    $queryParams['category'] = $categorySlug;
}

$queryBase = http_build_query($queryParams);

require __DIR__ . '/includes/header.php';
?>

<main class="layout">

    <section class="posts">

        <h2>Последние записи</h2>

        <form action="index.php" method="get">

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

        </form>

        <?php if ($categorySlug !== ''): ?>
            <p>Выбрана категория: <?= e($categorySlug) ?></p>
            <p>
                <a href="index.php">Сбросить фильтр</a>
            </p>
        <?php endif; ?>

        <?php if (count($posts) === 0): ?>

            <p class="empty">Записей не найдено.</p>

        <?php else: ?>

            <?php foreach ($posts as $post): ?>

                <article class="post">

                    <h3>
                        <a href="posts/view.php?id=<?= (int)$post['id'] ?>">
                            <?= e($post['title']) ?>
                        </a>
                    </h3>

                    <time>
                        <?= e($post['created_at']) ?>
                    </time>

                    <p>
                        <?= e(mb_substr($post['content'], 0, 250)) ?>...
                    </p>

                    <p>
                        Автор: <?= e($post['author_name']) ?>
                    </p>

                    <span class="category">
                        <?= e($post['category_name']) ?>
                    </span>

                    <p>
                        <a
                            class="read-more"
                            href="posts/view.php?id=<?= (int)$post['id'] ?>"
                        >
                            Читать далее
                        </a>
                    </p>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

        <?php if ($pages > 1): ?>

            <nav class="pagination">

                <?php for ($i = 1; $i <= $pages; $i++): ?>

                    <?php
                    $params = $queryParams;
                    $params['page'] = $i;
                    $url = 'index.php?' . http_build_query($params);
                    ?>

                    <?php if ($i === $page): ?>

                        <span class="page"><?= $i ?></span>

                    <?php else: ?>

                        <a href="<?= e($url) ?>"><?= $i ?></a>

                    <?php endif; ?>

                <?php endfor; ?>

            </nav>

        <?php endif; ?>

    </section>

    <aside>

        <h2>Категории</h2>

        <ul>

            <?php foreach ($categoryCounts as $category): ?>

                <li>
                    <a href="index.php?category=<?= e($category['slug']) ?>">
                        <?= e($category['name']) ?>
                        (<?= (int)$category['cnt'] ?>)
                    </a>
                </li>

            <?php endforeach; ?>

        </ul>

        <h2>Последние комментарии</h2>

        <?php if (count($recentComments) === 0): ?>

            <p>Комментариев пока нет.</p>

        <?php else: ?>

            <ul>

                <?php foreach ($recentComments as $comment): ?>

                    <li>
                        <strong><?= e($comment['author_name']) ?></strong>

                        <p><?= e($comment['content']) ?></p>

                        <small>
                            К записи: <?= e($comment['post_title']) ?>
                        </small>
                    </li>

                <?php endforeach; ?>

            </ul>

        <?php endif; ?>

    </aside>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
