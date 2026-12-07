<?php
session_start();
require __DIR__ . '/includes/functions.php';
$query = inputText($_GET, 'q');
$posts = array_merge($_SESSION['posts'] ?? [], getPosts());
if ($query !== '') {
    $pattern = '/' . preg_quote($query, '/') . '/iu';
    $posts = array_filter($posts, static function (array $post) use ($pattern): bool {
        return (bool) preg_match($pattern, implode("\n", [$post['title'], $post['content'], $post['continuation']]));
    });
}
$pageTitle = 'Главная';
require __DIR__ . '/includes/header.php';
?>
    <main class="layout">
        <section class="desktop">
            <h2>Записи дневника</h2>
            <div class="composer tools">
                <form method="get" action="index.php" role="search">
                    <label for="q">Поиск по дневнику</label>
                    <input type="search" id="q" name="q" value="<?= e($query) ?>" placeholder="Например, луна">
                    <button>Найти</button>
                </form>
                <a href="posts/add.php">Новая запись</a>
                <?php if ($query !== ''): ?><a href="index.php">Сбросить поиск</a><?php endif; ?>
            </div>
            <div class="board" id="posts" aria-label="Записи дневника">
                <?php if (!$posts): ?><p>Записей нет.</p><?php endif; ?>
                <?php foreach ($posts as $post): ?>
                    <article class="entry" data-id="<?= e($post['id']) ?>" data-category="<?= e($post['category']) ?>">
                        <h3><?= e($post['title']) ?></h3>
                        <time datetime="<?= e($post['date']) ?>"><?= e($post['date']) ?></time>
                        <p class="intro"><?= e($post['content']) ?></p>
                        <?php if ($post['continuation'] !== ''): ?><details><summary>Продолжение записи</summary><p><?= e($post['continuation']) ?></p></details><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <p role="status" id="status"></p>
        </section>
        <aside>
            <h2>Категории</h2>
            <ul>
                <li><button data-category="" aria-pressed="true">Все записи</button></li>
                <li><button data-category="Музыка" aria-pressed="false">Музыка</button></li>
                <li><button data-category="Фотоплёнка" aria-pressed="false">Фотоплёнка</button></li>
                <li><button data-category="Заметки" aria-pressed="false">Заметки</button></li>
            </ul>
        </aside>
        <div id="windows"></div>
    </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
