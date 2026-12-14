<?php
require __DIR__ . '/includes/functions.php';
$pageTitle = 'Главная';
require __DIR__ . '/includes/header.php';

$posts = getPosts();
?>

<div class="layout">
  <main>
    <section>
      <h2>Последние записи</h2>
      
      <?php if (empty($posts)): ?>
        <p>Записей пока нет. <a href="posts/add.php">Добавьте первую!</a></p>
      <?php else: ?>
        <?php foreach ($posts as $post): ?>
          <article class="post">
            <h3><?= e($post['title']) ?></h3>
            <p class="date">
              Опубликовано: 
              <time datetime="<?= e($post['created_at']) ?>"><?= e($post['created_at']) ?></time> 
              (<?= e($post['category']) ?>)
            </p>
            <p><?= e($post['content']) ?></p>
            
            <div class="actions" style="margin-top: 15px; display: flex; gap: 10px;">
              <a href="posts/view.php?id=<?= $post['id'] ?>" class="read-more">Читать</a>
              <a href="posts/edit.php?id=<?= $post['id'] ?>" class="read-more" style="background-color: #4a5568;">Изменить</a>
              <a href="posts/delete.php?id=<?= $post['id'] ?>" class="read-more" style="background-color: #e53e3e;">Удалить</a>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>

    </section>
  </main>

  <aside>
    <h2>Категории</h2>
    <ul>
      <?php foreach (getCategories() as $cat): ?>
        <li><a href="#"><?= e($cat['name']) ?></a></li>
      <?php endforeach; ?>
    </ul>
  </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>