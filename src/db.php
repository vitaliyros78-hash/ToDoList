<?php

declare(strict_types=1);

if (!defined('APP_BOOT')) {
    exit;
}

/**
 * Подключение к серверу MySQL без выбора базы данных.
 *
 * @param array{host:string,port:int,name:string,user:string,pass:string,charset:string} $db
 */
function dbConnectServer(array $db): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%d;charset=%s',
        $db['host'],
        (int) $db['port'],
        $db['charset']
    );

    return new PDO($dsn, $db['user'], $db['pass'], dbOptions());
}

/**
 * Общие настройки PDO.
 */
function dbOptions(): array
{
    return [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
}

/**
 * Ошибка «база данных не существует» (MySQL 1049).
 */
function isUnknownDatabase(PDOException $exception): bool
{
    return (int) ($exception->errorInfo[1] ?? 0) === 1049;
}

/**
 * Подключение к базе данных.
 *
 * @param array{host:string,port:int,name:string,user:string,pass:string,charset:string} $db
 */
function dbConnect(array $db): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $db['host'],
        (int) $db['port'],
        $db['name'],
        $db['charset']
    );

    return new PDO($dsn, $db['user'], $db['pass'], dbOptions());
}
