<?php
require dirname(__DIR__) . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = db()->prepare('DELETE FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    header('Location: index.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
$post = getPost($id);

if (!$post) {
    http_response_code(404);
    $pageTitle = 'Не найдено';
    require dirname(__DIR__) . '/includes/header.php';
    echo '<main class="layout"><p class="empty">Запись не найдена</p></main>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}

$pageTitle = 'Удаление';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <section>
    <h2>Точно удалить?</h2>
    <p>Запись «<?= e($post['title']) ?>» будет удалена без возможности восстановления.</p>

    <form method="post">
      <input type="hidden" name="id" value="<?= (int)$post['id'] ?>">
      <button type="submit" class="btn-danger">Да, удалить</button>
      <a href="view.php?id=<?= (int)$post['id'] ?>">Отмена</a>
    </form>
  </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>