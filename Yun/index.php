<?php

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Главная';
$basePath = '';

// Получаем параметры GET
$q = formValue($_GET['q'] ?? '');
$category = formValue($_GET['category'] ?? '');
$page = max(1, getPostId($_GET['page'] ?? 1));

// Вычисляем количество страниц
$totalPosts = getTotalPostsCount($q, $category);

$totalPages = max(
    1, (int) ceil($totalPosts / PER_PAGE)
);

$page = min($page, $totalPages);

// Получаем данные из базы
$posts = getPostsWithMeta($page, $q, $category);
$categories = getCategoryCounts();
$comments = getRecentComments();

require __DIR__ . '/includes/header.php';
?>

<div class="layout">

    <main>

        <h2>Последние записи</h2>

        <!-- Форма поиска -->
        <form action="index.php"
              method="get"
              class="search-form">

            <input type="text"
                   id="search-input"
                   name="q"
                   placeholder="Поиск по записям..."
                   value="<?= e($q) ?>">

            <?php if ($category !== ''): ?>

                <input type="hidden"
                       name="category"
                       value="<?= e($category) ?>">

            <?php endif; ?>

            <button type="submit">Поиск</button>

            <?php if ($q !== '' || $category !== ''): ?>

                <a href="index.php">Сбросить</a>

            <?php endif; ?>

        </form>

        <p class="search-result" id="search-result">
            Найдено записей: <?= e((string) $totalPosts) ?>
        </p>

        <!-- Вывод записей -->

        <section id="posts">

            <?php if (empty($posts)): ?>

                <p>Записи не найдены.</p>

            <?php endif; ?>

            <?php foreach ($posts as $post): ?>

                <article class="post-card"
                         data-category="<?= e($post['category_slug'] ?? '') ?>">

                    <img src="img/cover.svg"
                         alt="Обложка записи"
                         class="post-cover"
                         width="800"
                         height="200"
                         loading="lazy">
                    
                         <h3><?= e($post['title']) ?></h3>

                    <p class="post-meta">

                        <?= e($post['author_name'] ?? 'Без автора') ?>

                        ·

                        <?= e(date(
                            'd.m.Y',
                            strtotime($post['created_at'])
                        )) ?>

                    </p>

                    <span class="category-tag">
                        <?= e($post['category_name'] ?? 'Без категории') ?>
                    </span>

                    <p>
                        <?= e(mb_strimwidth(
                            $post['content'], 0, 250, '...'
                        )) ?>
                    </p>

                    

<div class="post-actions">

    <a data-action="view"
       href="posts/view.php?id=<?= e((string) $post['id']) ?>">
        Читать
    </a>

    <?php if (canEditPost($post)): ?>

        <a data-action="edit"
           href="posts/edit.php?id=<?= e((string) $post['id']) ?>">
            Изменить
        </a>

        <a data-action="delete"
           class="delete-link"
           href="posts/delete.php?id=<?= e((string) $post['id']) ?>">
            Удалить
        </a>

    <?php endif; ?>

</div>



                </article>

            <?php endforeach; ?>

        </section>

        <!-- Пагинация -->
        <div id="pagination-container">
        <?php if ($totalPages > 1): ?>

            <div class="pagination">

                <?php if ($page > 1): ?>

                    <a href="<?= e(pageUrl(
                        $page - 1, $q, $category
                    )) ?>">
                        ‹ Назад
                    </a>

                <?php endif; ?>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                    <a class="<?= $i === $page ? 'active' : '' ?>"
                       href="<?= e(pageUrl(
                           $i, $q, $category
                       )) ?>">
                        <?= e((string) $i) ?>
                    </a>

                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>

                    <a href="<?= e(pageUrl(
                        $page + 1, $q, $category
                    )) ?>">
                        Вперёд ›
                    </a>

                <?php endif; ?>

            </div>

        <?php endif; ?>
        </div>
        <p class="page-info" id="page-info">
            Страница <?= e((string) $page) ?>
            из <?= e((string) $totalPages) ?>
        </p>

    </main>

    <aside>

        <!-- Категории и счётчики -->

        <h2>Категории</h2>

        <ul class="category-counts">

            <li>
                <a href="<?= e(pageUrl(1, $q, '')) ?>">
                    Все записи
                </a>
            </li>

            <?php foreach ($categories as $cat): ?>

                <li>

                    <a class="<?= $category === $cat['slug'] ? 'active' : '' ?>"
                       href="<?= e(pageUrl(
                           1, $q, $cat['slug']
                       )) ?>">

                        <?= e($cat['name']) ?>

                        <span class="category-count">
                            <?= e((string) $cat['cnt']) ?>
                        </span>

                    </a>

                </li>

            <?php endforeach; ?>

        </ul>

        <!-- Последние комментарии -->

        <section class="recent-comments">

            <h2>Последние комментарии</h2>

            <?php if (empty($comments)): ?>

                <p>Комментариев пока нет.</p>

            <?php endif; ?>

            <?php foreach ($comments as $comment): ?>

                <div class="comment-item">

                    <p><?= e($comment['content']) ?></p>

                    <a href="posts/view.php?id=<?= e((string) $comment['post_id']) ?>">

                        <?= e($comment['title']) ?>

                    </a>

                    <small>
                        <?= e(date(
                            'd.m.Y',
                            strtotime($comment['created_at'])
                        )) ?>
                    </small>

                </div>

            <?php endforeach; ?>

        </section>

    </aside>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
