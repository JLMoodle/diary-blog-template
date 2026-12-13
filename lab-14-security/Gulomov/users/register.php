<?php
require_once __DIR__ . '/../includes/functions.php';
require_csrf();

$errors   = [];
$username = '';
$email    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';

    if (mb_strlen($username) < 3) {
        $errors[] = 'Имя пользователя — минимум 3 символа.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Введите корректный email.';
    }
    if (mb_strlen($password) < 8) {
        $errors[] = 'Пароль — минимум 8 символов.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Пароли не совпадают.';
    }
    if (!$errors && findUserByEmail($email)) {
        $errors[] = 'Этот email уже зарегистрирован.';
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = db()->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)');
            $stmt->execute([$username, $email, $hash]);
            header('Location: login.php');
            exit;
        } catch (PDOException $ex) {
            $errors[] = 'Не удалось зарегистрироваться. Попробуйте другое имя или email.';
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>
<h1>Регистрация</h1>

<?php foreach ($errors as $err): ?>
    <p style="color:red"><?= e($err) ?></p>
<?php endforeach; ?>

<form method="post">
    <?= csrf_field() ?>
    <p><label>Имя пользователя<br>
        <input type="text" name="username" value="<?= e($username) ?>" required></label></p>
    <p><label>Email<br>
        <input type="email" name="email" value="<?= e($email) ?>" required></label></p>
    <p><label>Пароль<br>
        <input type="password" name="password" required></label></p>
    <p><label>Повторите пароль<br>
        <input type="password" name="password_confirm" required></label></p>
    <button type="submit">Зарегистрироваться</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>