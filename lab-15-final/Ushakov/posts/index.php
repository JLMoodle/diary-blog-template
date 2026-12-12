<?php
require dirname(__DIR__) . '/includes/functions.php';

$pageTitle = 'Главная';
require dirname(__DIR__) . '/includes/header.php';

$posts = getPosts();

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $posts = array_filter($posts, function (array $post) use ($q): bool {
        return mb_stripos($post['title'], $q) !== false
            || mb_stripos($post['content'], $q) !== false;
    });
}
?>
<main class="layout">
  <section class="posts">
    <h2>Последние записи</h2>

    <form action="index.php" method="get">
      <input type="text" name="q" value="<?= e($_GET['q'] ?? '') ?>">
      <button>Поиск</button>
    </form>

    <?php if (count($posts) === 0): ?>
      <p class="empty">Записей пока нет.</p>
    <?php endif; ?>

    <?php foreach ($posts as $post): ?>
      <article class="post">
        <h3><?= e($post['title']) ?></h3>
        <?php $postDate = (string) ($post['created_at'] ?? $post['date'] ?? ''); ?>
        <time datetime="<?= e($postDate) ?>"><?= e($postDate) ?></time>
        <p><?= e($post['content']) ?></p>
        <?php if (!empty($post['category'])): ?>
          <span class="category"><?= e((string) $post['category']) ?></span>
        <?php endif; ?>

        <p>
          <a class="read-more" href="posts/view.php?id=<?= (int) $post['id'] ?>">Читать</a>
          · <a href="posts/edit.php?id=<?= (int) $post['id'] ?>">Изменить</a>
          · <a href="posts/delete.php?id=<?= (int) $post['id'] ?>">Удалить</a>
        </p>
      </article>
    <?php endforeach; ?>
  </section>

  <aside>
    <h2>Категории</h2>
  </aside>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>