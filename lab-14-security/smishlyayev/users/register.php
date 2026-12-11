<?php
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/password.php';
$username = field($_POST, 'username');
$email = field($_POST, 'email');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? null;
    if (!preg_match('/^.{3,80}$/uD', $username)) $errors[] = 'Имя должно содержать от 3 до 80 символов.';
    if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Введите корректную почту.';
    if (!is_string($password) || !validPassword($password)) $errors[] = 'Пароль должен содержать хотя бы 8 символов и занимать до 72 байт.';
    if ($password !== ($_POST['password_confirm'] ?? null)) $errors[] = 'Пароли должны совпадать.';
    if (!$errors) {
        try {
            query("INSERT INTO users(username,email,password_hash,role) VALUES(?,?,?,'author')",
                [$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
            redirectTo('login.php');
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) !== 1062) throw $error;
            $errors[] = 'Имя или почта уже используются.';
        }
    }
}
page('Регистрация');
?>
<main class="sheet"><h1>Регистрация</h1>
<?php foreach ($errors as $error): ?><p role="alert"><?= e($error) ?></p><?php endforeach; ?>
<form method="post"><?php csrf_field(); ?>
<label>Имя<input required name="username" autocomplete="username" value="<?= e($username) ?>"></label>
<label>Почта<input required type="email" name="email" autocomplete="email" value="<?= e($email) ?>"></label>
<label>Пароль<input required type="password" name="password" autocomplete="new-password"></label>
<label>Повторите пароль<input required type="password" name="password_confirm" autocomplete="new-password"></label>
<button>Зарегистрироваться</button> <a href="login.php">Войти</a></form></main></body></html>
