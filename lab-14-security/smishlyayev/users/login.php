<?php
require __DIR__ . '/../includes/functions.php';
$email = field($_POST, 'email');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = query('SELECT id,username,password_hash FROM users WHERE email=?', [$email])->fetch();
    $password = $_POST['password'] ?? null;
    if ($user && is_string($password) && strlen($password) <= 72 && !str_contains($password, "\0") && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION = ['user_id'=>(int)$user['id'], 'username'=>$user['username'], 'csrf_token'=>bin2hex(random_bytes(32))];
        redirectTo('../posts/index.php');
    }
    $error = 'Неверный логин или пароль.';
}
page('Вход');
?>
<main class="sheet"><h1>Вход в дневник</h1>
<?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post"><?php csrf_field(); ?>
<label>Почта<input required type="email" name="email" value="<?= e($email) ?>" autocomplete="username"></label>
<label>Пароль<input required type="password" name="password" autocomplete="current-password"></label>
<button>Войти</button> <a href="register.php">Регистрация</a></form></main></body></html>
