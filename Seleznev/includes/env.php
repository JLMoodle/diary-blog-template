<?php
/**
 * includes/env.php — загрузка настроек приложения из .env.
 */

$envFile = dirname(__DIR__, 2) . '/.env';

// Проверяем наличие конфигурационного файла.
if (!is_file($envFile) || !is_readable($envFile)) {
    throw new RuntimeException(
        'Файл .env не найден в корне репозитория. Создайте его на основе Seleznev/.env.example.'
    );
}

// Загружаем настройки в формате INI.
$settings = parse_ini_file(
    $envFile,
    false,
    INI_SCANNER_RAW
);

// Проверяем результат чтения.
if ($settings === false) {
    throw new RuntimeException(
        'Не удалось прочитать .env. Проверьте формат файла и комментарии.'
    );
}

// Обязательные параметры подключения.
$requiredSettings = [
    'DB_HOST',
    'DB_NAME',
    'DB_USER',
    'DB_PASS'
];

// Проверяем наличие всех параметров.
foreach ($requiredSettings as $key) {
    if (!array_key_exists($key, $settings)) {
        throw new RuntimeException(
            "В файле .env отсутствует параметр {$key}."
        );
    }
}

// Регистрируем переменные окружения.
foreach ($requiredSettings as $key) {
    $value = (string) $settings[$key];

    putenv($key . '=' . $value);
    $_ENV[$key] = $value;
}