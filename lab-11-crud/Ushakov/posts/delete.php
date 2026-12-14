<?php
require dirname(__DIR__) . '/includes/functions.php';

$id   = (int) ($_GET['id'] ?? 0);
$post = getPost($id);

if ($post === null) {
    http_response_code(404);
    $pageTitle = 'Запись не найдена';
    require dirname(__DIR__) . '/includes/header.php';
    echo '<main class="layout"><section><h2>Запись не найдена</h2></section></main>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = db()->prepare('DELETE FROM posts WHERE id = ?');
    $stmt->execute([$id]);

    header('Location: ../index.php');
    exit;
}

$pageTitle = 'Удаление';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <section>
    <h2>Удалить запись?</h2>
    <p>
      «<?= e($post['title']) ?>»
      удалится безвозвратно. Точно удалить?
    </p>

    <form action="delete.php?id=<?= (int) $post['id'] ?>" method="post">
      <button class="btn-danger" type="submit">Удалить</button>
      <a class="btn" href="view.php?id=<?= (int) $post['id'] ?>">Отмена</a>
    </form>
  </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>