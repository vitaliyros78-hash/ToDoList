<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require APP_ROOT . '/src/installer.php';

$db = $config['db'];
$pdo = null;
$status = 'error';
$error = '';
$errorDetails = '';
$mode = 'demo';

try {
    $pdo = dbConnect($db);
    $status = tasksTableExists($pdo) ? 'installed' : 'no_table';
} catch (PDOException $exception) {
    if (isUnknownDatabase($exception)) {
        $status = 'no_db';
    } else {
        error_log('Installer connection failed: ' . $exception->getMessage());
        $error = 'Не удалось подключиться к MySQL. Проверьте host, port, user и pass в config.php.';
        $errorDetails = $exception->getMessage();
    }
}

if ($status === 'installed') {
    redirect('index.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    $mode = in_array($_POST['mode'] ?? '', ['demo', 'clean'], true)
        ? (string) $_POST['mode']
        : 'demo';

    if (!csrfIsValid(is_string($token) ? $token : null)) {
        addFlash('error', 'Сессия истекла. Обновите страницу и попробуйте снова.');
        redirect('install.php');
    }

    if (!in_array($status, ['no_db', 'no_table'], true)) {
        $error = 'Установка недоступна: сначала исправьте подключение к базе данных в config.php.';
    } else {
        try {
            if ($status === 'no_db') {
                createDatabaseFromConfig($db);
                $pdo = dbConnect($db);
            }

            if ($pdo === null) {
                $pdo = dbConnect($db);
            }

            if (tasksTableExists($pdo)) {
                addFlash('success', 'База данных уже установлена.');
                redirect('index.php');
            }

            installTaskTable($pdo, $mode === 'demo');

            addFlash(
                'success',
                $mode === 'demo'
                    ? 'Установка завершена: таблица создана, демо-задачи добавлены.'
                    : 'Установка завершена: создана пустая таблица задач.'
            );
            redirect('index.php');
        } catch (PDOException $exception) {
            error_log('Database installation failed: ' . $exception->getMessage());
            $error = 'Не удалось установить базу данных.';
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);

            if ($status === 'no_db' || in_array($driverCode, [1044, 1045, 1142], true)) {
                $error .= ' Создайте базу данных в панели хостинга и обновите страницу.';
            } else {
                $error .= ' Проверьте права пользователя БД и параметры в config.php.';
            }

            $errorDetails = $exception->getMessage();
        } catch (RuntimeException $exception) {
            error_log('Database installation failed: ' . $exception->getMessage());
            $error = $exception->getMessage();
        }
    }
}

$installable = in_array($status, ['no_db', 'no_table'], true);
$flash = takeFlash();
$csrf = csrfToken();

require APP_ROOT . '/views/install.php';
