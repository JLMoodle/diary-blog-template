<?php
require __DIR__ . '/../includes/functions.php';

$errors = [];
$old = ['username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        http_response_code(403);
        echo 'CSRF-проверка не пройдена.';
        exit;
    }

    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    if (mb_strlen($username) < 3) $errors['username'] = 'Имя — минимум 3 символа';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Некорректный email';
    if (mb_strlen($password) < 8) $errors['password'] = 'Пароль — минимум 8 символов';
    if ($password !== $password_confirm) $errors['password_confirm'] = 'Пароли не совпадают';

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = db()->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)');
        try {
            $stmt->execute([$username, $email, $hash]);
            header('Location: login.php');
            exit;
        } catch (PDOException $e) {
            $errors['email'] = 'Пользователь с таким email уже существует';
        }
    }
    $old['username'] = $username;
    $old['email'] = $email;
}

$pageTitle = 'Регистрация';
require __DIR__ . '/../includes/header.php';
?>
<main class="layout">
    <h2>Регистрация</h2>
    <form action="" method="post">
        <?php csrf_field(); ?>
        <div class="frm-row">
            <label for="username">Имя пользователя</label>
            <input type="text" id="username" name="username" value="<?= e($old['username']) ?>">
            <?php if (isset($errors['username'])): ?><p class="error"><?= e($errors['username']) ?></p><?php endif; ?>
        </div>
        <div class="frm-row">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($old['email']) ?>">
            <?php if (isset($errors['email'])): ?><p class="error"><?= e($errors['email']) ?></p><?php endif; ?>
        </div>
        <div class="frm-row">
            <label for="password">Пароль (мин. 8 символов)</label>
            <input type="password" id="password" name="password">
            <?php if (isset($errors['password'])): ?><p class="error"><?= e($errors['password']) ?></p><?php endif; ?>
        </div>
        <div class="frm-row">
            <label for="password_confirm">Повторите пароль</label>
            <input type="password" id="password_confirm" name="password_confirm">
            <?php if (isset($errors['password_confirm'])): ?><p class="error"><?= e($errors['password_confirm']) ?></p><?php endif; ?>
        </div>
        <button type="submit">Зарегистрироваться</button>
    </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>