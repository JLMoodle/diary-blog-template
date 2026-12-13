<?php
require_once __DIR__ . '/../includes/functions.php';
require_csrf();

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = findUserByEmail($email);

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        header('Location: ../index.php');
        exit;
    }
    $error = 'Неверный логин или пароль.';
}

require __DIR__ . '/../includes/header.php';
?>
<h1>Вход</h1>

<?php if ($error): ?>
    <p style="color:red"><?= e($error) ?></p>
<?php endif; ?>

<form method="post">
    <?= csrf_field() ?>
    <p><label>Email<br>
        <input type="email" name="email" value="<?= e($email) ?>" required></label></p>
    <p><label>Пароль<br>
        <input type="password" name="password" required></label></p>
    <button type="submit">Войти</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>