<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

require_valid_csrf_or_403();

$q = trim((string) ($_GET['q'] ?? ''));
$errors = [];
$formTitle = '';
$formContent = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formTitle = trim((string) ($_POST['title'] ?? ''));
    $formContent = trim((string) ($_POST['content'] ?? ''));

    if (mb_strlen($formTitle) < 3) {
        $errors[] = 'Заголовок должен содержать минимум 3 символа.';
    }

    if (mb_strlen($formContent) < 20) {
        $errors[] = 'Текст записи должен содержать минимум 20 символов.';
    }

    if ($errors === []) {
        createPost($formTitle, $formContent, current_user_id());
        header('Location: index.php');
        exit;
    }
}

$pageTitle = 'Главная';
$basePath = '';
$posts = getPosts($q);

require_once __DIR__ . '/includes/header.php';
?>
<main class="container layout">
  <section class="card">
    <h2>Поиск записей</h2>
    <form action="index.php" method="get" class="search-form">
      <input
        type="text"
        name="q"
        placeholder="Поиск по заголовку или тексту..."
        value="<?= e($q) ?>"
      >
      <button type="submit">Найти</button>
      <?php if ($q !== ''): ?>
        <a href="index.php" class="reset-link">Сбросить</a>
      <?php endif; ?>
    </form>
  </section>

  <section class="card">
    <h2>Новая запись</h2>

    <?php if ($errors !== []): ?>
      <div class="form-errors" role="alert">
        <ul>
          <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form action="index.php" method="post" class="post-form">
      <?php csrf_field(); ?>
      <div class="form-field">
        <label for="title">Заголовок</label>
        <input id="title" type="text" name="title" value="<?= e($formTitle) ?>">
      </div>
      <div class="form-field">
        <label for="content">Текст записи</label>
        <textarea id="content" name="content" rows="4"><?= e($formContent) ?></textarea>
      </div>
      <button type="submit">Опубликовать</button>
    </form>
  </section>

  <section>
    <h2>Записи</h2>
    <?php if ($posts === []): ?>
      <article class="card">
        <p>Записей не найдено.</p>
      </article>
    <?php else: ?>
      <?php foreach ($posts as $post): ?>
        <article class="card">
          <h3><?= e((string) ($post['title'] ?? '')) ?></h3>
          <div class="post-meta">
            <time datetime="<?= e((string) ($post['created_at'] ?? '')) ?>">
              <?= e((string) ($post['created_at'] ?? '')) ?>
            </time>
          </div>
          <p><?= e((string) ($post['content'] ?? '')) ?></p>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</main>
<?php
require_once __DIR__ . '/includes/footer.php';
