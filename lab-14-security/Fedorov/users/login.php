<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

require_valid_csrf_or_403();

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $user = $email !== '' ? findUserByEmail($email) : null;

    if (
        $user !== null &&
        is_string($user['password_hash'] ?? null) &&
        password_verify($password, $user['password_hash'])
    ) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        header('Location: ../index.php');
        exit;
    }

    $errors[] = 'Неверный логин или пароль';
}

$pageTitle = 'Вход';
$basePath = '..';

require_once __DIR__ . '/../includes/header.php';
?>
<main class="container layout">
  <section class="card">
    <h2>Вход в аккаунт</h2>

    <?php if ($errors !== []): ?>
      <div class="form-errors" role="alert">
        <ul>
          <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form action="" method="post" class="post-form">
      <?php csrf_field(); ?>
      <div class="form-field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="<?= e($email) ?>">
      </div>

      <div class="form-field">
        <label for="password">Пароль</label>
        <input id="password" type="password" name="password">
      </div>

      <button type="submit">Войти</button>
    </form>
  </section>
</main>
<?php
require_once __DIR__ . '/../includes/footer.php';
