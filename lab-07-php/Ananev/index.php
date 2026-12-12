<?php
// Подключаем функции
require __DIR__ . '/includes/functions.php';

// Задаем заголовок страницы
$pageTitle = 'Главная';

// Подключаем шапку
require __DIR__ . '/includes/header.php';

// Получаем записи
$posts = getPosts();
?>

<div class="layout">
  <main>
    <section>
      <h2>Последние записи</h2>
      
      <?php foreach ($posts as $post): ?>
        <article class="post">
          <h3><?= e($post['title']) ?></h3>
          <p class="date">
            Опубликовано: 
            <time datetime="<?= e($post['date']) ?>"><?= e($post['date']) ?></time> 
            • <?= e($post['author']) ?>
          </p>
          <p><?= e($post['content']) ?></p>
          <a href="#" class="read-more">Читать далее</a>
        </article>
      <?php endforeach; ?>

    </section>
  </main>

  <aside>
    <h2>Категории</h2>
    <ul>
      <li><a href="#">Учёба</a></li>
      <li><a href="#">Хобби</a></li>
      <li><a href="#">Технологии</a></li>
      <li><a href="#">Жизнь</a></li>
    </ul>
  </aside>
</div>

<?php 
// Подключаем подвал
require __DIR__ . '/includes/footer.php'; 
?>