<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

try {
    $pdo = dbConnect($config['db']);

    if (!tasksTableExists($pdo)) {
        redirect('install.php');
    }
} catch (PDOException $exception) {
    if (isUnknownDatabase($exception)) {
        redirect('install.php');
    }

    error_log('Database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit(
        '<!doctype html><html lang="ru"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Нет соединения с базой данных</title>'
        . '<link rel="stylesheet" href="assets/style.css">'
        . '</head><body><div class="page"><main class="panel"><div class="panel__inner fatal">'
        . '<h1>Нет соединения с базой данных</h1>'
        . '<p>Проверьте параметры в config.php и убедитесь, что MySQL запущен.</p>'
        . '</div></main></div></body></html>'
    );
}

$filter = normalizeFilter($_GET['filter'] ?? 'all');
$errors = [];
$oldTitle = '';
$oldDueDate = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $filter = normalizeFilter($_POST['filter'] ?? 'all');
    $redirectTo = filterUrl($filter);
    $token = $_POST['csrf_token'] ?? null;

    if (!csrfIsValid(is_string($token) ? $token : null)) {
        addFlash('error', 'Сессия истекла. Обновите страницу и попробуйте снова.');
        redirect($redirectTo);
    }

    try {
        switch ($action) {
            case 'create':
                $oldTitle = normalizeTitle((string) ($_POST['title'] ?? ''));
                $oldDueDate = trim((string) ($_POST['due_date'] ?? ''));
                $dueDate = null;

                if ($oldTitle === '') {
                    $errors[] = 'Введите текст задачи.';
                } elseif (mb_strlen($oldTitle, 'UTF-8') > TASK_TITLE_MAX) {
                    $errors[] = 'Название задачи не должно быть длиннее ' . TASK_TITLE_MAX . ' символов.';
                }

                if ($oldDueDate !== '') {
                    $dueDate = parseDueDate($oldDueDate);

                    if ($dueDate === null) {
                        $errors[] = 'Укажите корректную дату срока.';
                    } elseif (isDueDateInPast($dueDate)) {
                        $errors[] = 'Срок не может быть раньше сегодняшнего дня.';
                    }
                }

                if ($errors === []) {
                    taskCreate($pdo, $oldTitle, $dueDate);
                    addFlash('success', 'Задача добавлена.');
                    redirect($redirectTo);
                }
                break;

            case 'toggle':
                $id = filter_var(
                    $_POST['id'] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                if ($id === false) {
                    addFlash('error', 'Некорректная задача.');
                    redirect($redirectTo);
                }

                $done = ($_POST['done'] ?? '') === '1';

                if (taskSetDone($pdo, $id, $done)) {
                    addFlash('success', $done ? 'Задача выполнена.' : 'Задача возвращена в работу.');
                } else {
                    addFlash('error', 'Задача не найдена.');
                }
                redirect($redirectTo);

            case 'delete':
                $id = filter_var(
                    $_POST['id'] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                if ($id === false) {
                    addFlash('error', 'Некорректная задача.');
                    redirect($redirectTo);
                }

                if (taskDelete($pdo, $id)) {
                    addFlash('success', 'Задача удалена.');
                } else {
                    addFlash('error', 'Задача не найдена.');
                }
                redirect($redirectTo);

            default:
                addFlash('error', 'Неизвестное действие.');
                redirect($redirectTo);
        }
    } catch (PDOException $exception) {
        error_log('Task operation failed: ' . $exception->getMessage());
        addFlash('error', 'Не удалось выполнить операцию. Попробуйте ещё раз.');
        redirect($redirectTo);
    }
}

$stats = tasksStats($pdo);
$tasks = tasksList($pdo, $filter);
$flash = takeFlash();
$percent = $stats['total'] > 0
    ? (int) round($stats['done'] / $stats['total'] * 100)
    : 0;
$pageTitle = 'Список задач';

ob_start();
require APP_ROOT . '/views/tasks.php';
$content = (string) ob_get_clean();

require APP_ROOT . '/views/layout.php';
