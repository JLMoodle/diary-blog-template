<?php
/**
 * users/login.php — авторизация пользователя.
 */

require dirname(__DIR__) . '/includes/functions.php';

// Проверяем CSRF до обработки POST
require_csrf();

$error = null;

$old = [
    'email' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Получаем данные формы
    $emailInput = $_POST['email'] ?? '';
    $passwordInput = $_POST['password'] ?? '';

    $old['email'] = is_string($emailInput)
        ? trim($emailInput)
        : '';

    $password = is_string($passwordInput)
        ? $passwordInput
        : '';

    // Ищем пользователя
    $user = findUserByEmail($old['email']);

    // Проверяем существование пользователя и пароль
    if (
        $user !== null &&
        password_verify($password, $user['password_hash'])
    ) {

        // Защита от фиксации сессии
        session_regenerate_id(true);

        // Обновляем CSRF-токен после входа
        unset($_SESSION['csrf_token']);

        // Сохраняем данные авторизованного пользователя
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];

        // Перенаправляем на главную
        header('Location: /index.php');
        exit;
    }

    // Общая ошибка, не раскрывающая причину отказа
    $error = 'Неверный логин или пароль';
}

// HTML подключаем после обработки POST
$pageTitle = 'Вход';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <section>
    <h2>Вход</h2>

    <?php if ($error !== null): ?>
      <p class="flash flash-error"><?= e($error) ?></p>
    <?php endif; ?>

    <form action="" method="post" novalidate>
      <?= csrf_field() ?>

      <div class="frm-row">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" value="<?= e($old['email']) ?>">
      </div>

      <div class="frm-row">
        <label for="password">Пароль</label>
        <input type="password" id="password" name="password">
      </div>

      <button type="submit">Войти</button>
    </form>
  </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>