<?php
/**
 * users/register.php — безопасная регистрация.
 */

require dirname(__DIR__) . '/includes/functions.php';

// CSRF проверяем до обработки POST
require_csrf();

$errors = [];

$old = [
    'username' => '',
    'email' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Получаем и проверяем типы входных данных
    $usernameInput = $_POST['username'] ?? '';
    $emailInput = $_POST['email'] ?? '';
    $passwordInput = $_POST['password'] ?? '';
    $confirmInput = $_POST['password_confirm'] ?? '';

    $old['username'] = is_string($usernameInput)
        ? trim($usernameInput)
        : '';

    $old['email'] = is_string($emailInput)
        ? trim($emailInput)
        : '';

    $password = is_string($passwordInput)
        ? $passwordInput
        : '';

    $confirm = is_string($confirmInput)
        ? $confirmInput
        : '';

    // Проверка логина
    $usernameLength = mb_strlen($old['username'], 'UTF-8');

    if ($usernameLength < 3 || $usernameLength > 80) {
        $errors['username'] = 'Логин должен содержать от 3 до 80 символов.';
    }

    // Проверка email
    if (
        !filter_var($old['email'], FILTER_VALIDATE_EMAIL) ||
        mb_strlen($old['email'], 'UTF-8') > 190
    ) {
        $errors['email'] = 'Некорректный e-mail.';
    }

    // Проверка пароля
    if (strlen($password) < 8) {
        $errors['password'] = 'Пароль должен содержать минимум 8 символов.';
    }

    if ($password !== $confirm) {
        $errors['password_confirm'] = 'Пароли не совпадают.';
    }

    // Проверка уникальности логина
    if (
        !isset($errors['username']) &&
        findUserByUsername($old['username']) !== null
    ) {
        $errors['username'] = 'Этот логин уже занят.';
    }

    // Проверка уникальности email
    if (
        !isset($errors['email']) &&
        findUserByEmail($old['email']) !== null
    ) {
        $errors['email'] = 'Этот e-mail уже зарегистрирован.';
    }

    // Если ошибок нет, создаём пользователя
    if (empty($errors)) {

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = db()->prepare(
            "INSERT INTO users (username, email, password_hash, role)
             VALUES (?, ?, ?, 'reader')"
        );

        $stmt->execute([
            $old['username'],
            $old['email'],
            $hash
        ]);

        // Перенаправление после успешной регистрации
        header('Location: /users/login.php');
        exit;
    }
}

// HTML подключаем только после обработки POST
$pageTitle = 'Регистрация';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <section>
    <h2>Регистрация</h2>

    <form action="" method="post" novalidate>
      <?= csrf_field() ?>

      <div class="frm-row">
        <label for="username">Логин</label>
        <input type="text" id="username" name="username" value="<?= e($old['username']) ?>">
        <?php if (isset($errors['username'])): ?>
          <p class="error"><?= e($errors['username']) ?></p>
        <?php endif; ?>
      </div>

      <div class="frm-row">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" value="<?= e($old['email']) ?>">
        <?php if (isset($errors['email'])): ?>
          <p class="error"><?= e($errors['email']) ?></p>
        <?php endif; ?>
      </div>

      <div class="frm-row">
        <label for="password">Пароль</label>
        <input type="password" id="password" name="password">
        <?php if (isset($errors['password'])): ?>
          <p class="error"><?= e($errors['password']) ?></p>
        <?php endif; ?>
      </div>

      <div class="frm-row">
        <label for="password_confirm">Пароль ещё раз</label>
        <input type="password" id="password_confirm" name="password_confirm">
        <?php if (isset($errors['password_confirm'])): ?>
          <p class="error"><?= e($errors['password_confirm']) ?></p>
        <?php endif; ?>
      </div>

      <button type="submit">Зарегистрироваться</button>
    </form>
  </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>