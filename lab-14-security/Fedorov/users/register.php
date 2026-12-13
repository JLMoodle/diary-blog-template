<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

require_valid_csrf_or_403();

$errors = [];
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    if (mb_strlen($username) < 3) {
        $errors[] = 'Имя пользователя должно содержать минимум 3 символа.';
    }

    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = 'Укажите корректный email.';
    }

    if (mb_strlen($password) < 8) {
        $errors[] = 'Пароль должен содержать минимум 8 символов.';
    } elseif ($password !== $passwordConfirm) {
        $errors[] = 'Пароли не совпадают.';
    }

    if ($errors === [] && isUserIdentityTaken($username, $email)) {
        $errors[] = 'Пользователь с таким именем или email уже зарегистрирован.';
    }

    if ($errors === []) {
        createUser($username, $email, $password);
        header('Location: login.php');
        exit;
    }
}

$pageTitle = 'Регистрация';
$basePath = '..';

require_once __DIR__ . '/../includes/header.php';
?>
<main class="container layout">
  <section class="card">
    <h2>Регистрация</h2>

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
        <label for="username">Имя пользователя</label>
        <input id="username" type="text" name="username" value="<?= e($username) ?>">
      </div>

      <div class="form-field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="<?= e($email) ?>">
      </div>

      <div class="form-field">
        <label for="password">Пароль (не менее 8 символов)</label>
        <input id="password" type="password" name="password">
      </div>

      <div class="form-field">
        <label for="password_confirm">Повторите пароль</label>
        <input id="password_confirm" type="password" name="password_confirm">
      </div>

      <button type="submit">Зарегистрироваться</button>
    </form>
  </section>
</main>
<?php
require_once __DIR__ . '/../includes/footer.php';
