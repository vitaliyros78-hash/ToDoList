<?php

declare(strict_types=1);

if (!defined('APP_BOOT')) {
    exit;
}

/**
 * Читает SQL-файл и возвращает отдельные запросы без комментариев.
 *
 * @return list<string>
 */
function sqlStatementsFromFile(string $relativePath): array
{
    $path = APP_ROOT . $relativePath;
    $sql = @file_get_contents($path);

    if ($sql === false) {
        throw new RuntimeException(
            'Не найден файл ' . $relativePath . '. Проверьте целостность проекта.'
        );
    }

    // Убираем однострочные комментарии, чтобы не разбить запросы по ';' внутри них.
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;

    $statements = [];

    foreach (explode(';', $sql) as $statement) {
        $statement = trim($statement);

        if ($statement !== '') {
            $statements[] = $statement;
        }
    }

    return $statements;
}

/**
 * Выполняет набор SQL-запросов подряд.
 *
 * @param list<string> $statements
 */
function runSqlStatements(PDO $pdo, array $statements): void
{
    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }
}

/**
 * Создаёт базу данных из config.php, если у пользователя есть на это права.
 *
 * @param array{host:string,port:int,name:string,user:string,pass:string,charset:string} $db
 */
function createDatabaseFromConfig(array $db): void
{
    $server = dbConnectServer($db);
    $name = '`' . str_replace('`', '``', (string) $db['name']) . '`';

    $server->exec(
        'CREATE DATABASE IF NOT EXISTS ' . $name
        . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );
}

/**
 * Создаёт таблицу задач и, при необходимости, добавляет демо-данные.
 */
function installTaskTable(PDO $pdo, bool $withDemo): void
{
    runSqlStatements($pdo, sqlStatementsFromFile('/sql/schema.sql'));

    if (!$withDemo) {
        return;
    }

    $count = (int) $pdo->query('SELECT COUNT(*) FROM tasks')->fetchColumn();

    if ($count === 0) {
        runSqlStatements($pdo, sqlStatementsFromFile('/sql/demo.sql'));
    }
}
