<?php
require __DIR__ . '/includes/functions.php';
$posts = getPosts();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Мой дневник — Лаб 9</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header><h1>Мой дневник</h1></header>
  <main class="layout">
    <?php foreach ($posts as $post): ?>
      <article class="post">
        <h3><?= e($post['title'] ?? '') ?></h3>
        <time datetime="<?= e($post['created_at'] ?? '') ?>"><?= e($post['created_at'] ?? '') ?></time>
        <p><?= e($post['content'] ?? '') ?></p>
      </article>
    <?php endforeach; ?>
  </main>
  <footer><p>2026 Мой дневник</p></footer>
</body>
</html>
