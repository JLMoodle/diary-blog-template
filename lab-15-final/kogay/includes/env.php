<?php
/**
 * includes/env.php — загрузка переменных из .env
 * в формате INI через parse_ini_file().
 */

$envFile = dirname(__DIR__) . '/.env';

if (is_readable($envFile)) {
    $config = parse_ini_file($envFile, false, INI_SCANNER_RAW);

    if ($config === false) {
        throw new RuntimeException('Не удалось прочитать файл .env');
    }

    foreach ($config as $key => $value) {
        putenv("$key=$value");
        $_ENV[$key] = $value;
    }
}