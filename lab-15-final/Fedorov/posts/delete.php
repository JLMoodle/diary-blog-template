<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

require_valid_csrf_or_403();

$userId = current_user_id();
if ($userId === null) {
    header('Location: ../users/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postId = (int) ($_POST['id'] ?? 0);
    $existing = getPostWithMetaById($postId);

    if ($existing === null) {
        http_response_code(404);
        echo 'Запись не найдена.';
        exit;
    }

    if (!canModifyPost($existing, $userId)) {
        http_response_code(403);
        echo 'Удалить запись может только её автор.';
        exit;
    }

    deletePost($postId);
    header('Location: ../index.php');
    exit;
}

$id = (int) ($_GET['id'] ?? 0);
$post = getPostWithMetaById($id);

if ($post === null) {
    http_response_code(404);
    $pageTitle = 'Запись не найдена';
    $basePath = '..';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <main class="container">
      <section class="card">
        <h2>Запись не найдена</h2>
        <div class="post-actions">
          <a href="../index.php">На главную</a>
        </div>
      </section>
    </main>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

if (!canModifyPost($post, $userId)) {
    http_response_code(403);
    $pageTitle = 'Доступ запрещён';
    $basePath = '..';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <main class="container">
      <section class="card">
        <h2>Доступ запрещён</h2>
        <p>Удалить запись может только её автор.</p>
        <div class="post-actions">
          <a href="view.php?id=<?= $id ?>">Назад к записи</a>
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
<main class="container">
  <section class="card">
    <h2>Удаление записи</h2>
    <p>Точно удалить запись «<?= e((string) ($post['title'] ?? '')) ?>»?</p>
    <form action="" method="post" class="post-form">
      <?php csrf_field(); ?>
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
