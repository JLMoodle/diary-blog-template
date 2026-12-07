<?php
require __DIR__ . '/includes/functions.php';
$pageTitle = 'Главная';
require __DIR__ . '/includes/header.php';
?>
    <main class="layout">
        <section class="desktop">
            <h2>Последние записи</h2>
            <div class="board" id="posts" aria-label="Записи дневника">
                <?php foreach (getPosts() as $post): ?>
                    <article class="entry" data-id="<?= e($post['id']) ?>" data-category="<?= e($post['category']) ?>">
                        <h3><?= e($post['title']) ?></h3>
                        <time datetime="<?= e($post['date']) ?>"><?= e($post['date']) ?></time>
                        <p class="intro"><?= e($post['content']) ?></p>
                        <details><summary>Продолжение записи</summary><p><?= e($post['continuation']) ?></p></details>
                    </article>
                <?php endforeach; ?>
            </div>
            <details class="composer">
                <summary>Новая запись</summary>
                <form novalidate>
                    <label for="title">Заголовок</label>
                    <input id="title" name="title" required minlength="3" aria-describedby="title-error">
                    <p class="error" id="title-error"></p>
                    <label for="category">Категория</label>
                    <select id="category" name="category" required aria-describedby="category-error">
                        <option value="">Выберите категорию</option>
                        <option>Музыка</option><option>Фотоплёнка</option><option>Заметки</option>
                    </select>
                    <p class="error" id="category-error"></p>
                    <label for="content">Текст записи</label>
                    <textarea id="content" name="content" rows="4" required minlength="20" aria-describedby="content-error"></textarea>
                    <p class="error" id="content-error"></p>
                    <button type="submit">Сохранить</button>
                </form>
            </details>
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
