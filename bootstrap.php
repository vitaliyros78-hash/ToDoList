<?php

declare(strict_types=1);

define('APP_BOOT', true);
define('APP_ROOT', __DIR__);

date_default_timezone_set('UTC');

$configPath = APP_ROOT . '/config.php';

if (!is_file($configPath)) {
    $message = 'Файл config.php не найден. Скопируйте config.example.php в config.php '
        . 'и укажите параметры подключения к базе данных.';

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }

    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    exit(
        '<!doctype html><html lang="ru"><meta charset="utf-8">'
        . '<title>Сайт не настроен</title>'
        . '<h1>Сайт не настроен</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>'
    );
}

$config = require $configPath;

if (!is_array($config) || !isset($config['db']) || !is_array($config['db'])) {
    $message = 'Файл config.php заполнен неверно: отсутствует секция "db".';

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }

    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    exit('<!doctype html><html lang="ru"><meta charset="utf-8"><h1>Сайт не настроен</h1><p>'
        . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>');
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require APP_ROOT . '/src/db.php';
require APP_ROOT . '/src/helpers.php';
require APP_ROOT . '/src/tasks.php';
