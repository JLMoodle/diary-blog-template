<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postId = (int) ($_POST['id'] ?? 0);
    if ($postId > 0) {
        deletePostById($postId);
    }

    header('Location: ../index.php');
    exit;
}

$id = (int) ($_GET['id'] ?? 0);
$post = getPostById($id);

if ($post === null) {
    http_response_code(404);
    $pageTitle = 'Запись не найдена';
    $basePath = '..';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <main class="container layout">
      <section class="post">
        <h2>Запись не найдена</h2>
        <p>Запись уже удалена или не существует.</p>
        <div class="post-actions">
          <a href="../index.php">На главную</a>
        </div>
      </section>
    </main>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$pageTitle = 'Удаление записи';
$basePath = '..';

require_once __DIR__ . '/../includes/header.php';
?>
<main class="container layout">
  <section class="post">
    <h2>Удаление записи</h2>
    <p>Точно удалить запись «<?= e((string) ($post['title'] ?? '')) ?>»?</p>

    <form action="" method="post" class="post-form">
      <input type="hidden" name="id" value="<?= $id ?>">
      <div class="post-actions">
        <button type="submit" class="btn-danger">Точно удалить</button>
        <a href="view.php?id=<?= $id ?>">Отмена</a>
      </div>
    </form>
  </section>
</main>
<?php
require_once __DIR__ . '/../includes/footer.php';
