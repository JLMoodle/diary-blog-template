
<?php

require_once __DIR__ . '/../includes/functions.php';

require_csrf();

$pageTitle = 'Регистрация';
$basePath = '../';

$errors = [];
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = formValue($_POST['username'] ?? '');
    $email = formValue($_POST['email'] ?? '');

    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    // Проверка имени пользователя
    if (mb_strlen($username) < 3 ||
        mb_strlen($username) > 100) {

        $errors[] = 'Имя должно содержать от 3 до 100 символов.';
    }

    // Проверка электронной почты
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 255) {

        $errors[] = 'Введите корректную электронную почту.';
    }

    // Проверка пароля
    if (!is_string($password) ||
        mb_strlen($password) < 8 ||
        strlen($password) > 72) {

        $errors[] = 'Пароль должен содержать минимум 8 символов и не более 72 байт.';
    }

    if ($password !== $confirm) {
        $errors[] = 'Пароли не совпадают.';
    }

    if (empty($errors)) {

        // Проверяем существование пользователя
        $stmt = db()->prepare(
            'SELECT id FROM users
             WHERE email = ? OR username = ?'
        );

        $stmt->execute([$email, $username]);

        if ($stmt->fetch()) {

            $errors[] = 'Пользователь с таким именем или email уже существует.';

        } else {

            // Хеширование пароля
            $hash = password_hash(
                $password, PASSWORD_DEFAULT
            );

            try {

                $stmt = db()->prepare(
                    'INSERT INTO users
                     (username, email, password_hash)
                     VALUES (?, ?, ?)'
                );

                $stmt->execute([
                    $username,
                    $email,
                    $hash
                ]);

                header('Location: login.php', true, 303);
                exit;

            } catch (PDOException $error) {

                $errors[] = 'Не удалось зарегистрировать пользователя.';
            }
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>

<main class="auth-page">

    <div class="auth-card">

        <h2>Регистрация</h2>

        <p class="auth-description">
            Создайте аккаунт в нашем блоге
        </p>

        <?php foreach ($errors as $error): ?>

            <p class="auth-error">
                <?= e($error) ?>
            </p>

        <?php endforeach; ?>

        <form method="post" class="auth-form">

            <?php csrf_field(); ?>

            <label for="username">Имя пользователя</label>

            <input type="text"
                   id="username"
                   name="username"
                   value="<?= e($username) ?>"
                   minlength="3"
                   maxlength="100"
                   autocomplete="username"
                   required>

            <label for="email">Электронная почта</label>

            <input type="email"
                   id="email"
                   name="email"
                   value="<?= e($email) ?>"
                   maxlength="255"
                   autocomplete="email"
                   required>

            <label for="password">Пароль</label>

            <input type="password"
                   id="password"
                   name="password"
                   minlength="8"
                   autocomplete="new-password"
                   required>

            <label for="password_confirm">
                Повторите пароль
            </label>

            <input type="password"
                   id="password_confirm"
                   name="password_confirm"
                   autocomplete="new-password"
                   required>

            <button type="submit">
                Зарегистрироваться
            </button>

        </form>

        <p class="auth-bottom">
            Уже есть аккаунт?
            <a href="login.php">Войти</a>
        </p>

    </div>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
