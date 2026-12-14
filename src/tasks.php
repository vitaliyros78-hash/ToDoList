<?php

declare(strict_types=1);

if (!defined('APP_BOOT')) {
    exit;
}

const TASK_TITLE_MAX = 255;

/**
 * Приводит ввод пользователя к однострочному виду.
 */
function normalizeTitle(string $raw): string
{
    $collapsed = preg_replace('/\s+/u', ' ', $raw);

    return trim($collapsed ?? $raw);
}

/**
 * Разрешённые значения фильтра.
 */
function normalizeFilter(mixed $value): string
{
    return in_array($value, ['all', 'active', 'done'], true) ? $value : 'all';
}

/**
 * Проверяет и нормализует дату срока (формат Y-m-d).
 * Возвращает null, если дата некорректна.
 */
function parseDueDate(string $value): ?string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

    if ($date === false || $date->format('Y-m-d') !== $value) {
        return null;
    }

    return $date->format('Y-m-d');
}

/**
 * Сегодняшняя дата в формате Y-m-d (UTC — как и остальные даты проекта).
 */
function todayDate(): string
{
    return (new DateTimeImmutable('today', new DateTimeZone('UTC')))->format('Y-m-d');
}

/**
 * Срок раньше сегодняшнего дня.
 */
function isDueDateInPast(string $dueDate): bool
{
    $due = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);

    if ($due === false) {
        return false;
    }

    return $due->format('Y-m-d') < todayDate();
}

/**
 * Просрочена ли активная задача.
 */
function isTaskOverdue(?string $dueDate, bool $isDone): bool
{
    if ($isDone || $dueDate === null || $dueDate === '') {
        return false;
    }

    return isDueDateInPast($dueDate);
}

/**
 * Есть ли в базе таблица задач.
 */
function tasksTableExists(PDO $pdo): bool
{
    $statement = $pdo->query("SHOW TABLES LIKE 'tasks'");

    return $statement->fetchColumn() !== false;
}

/**
 * Список задач с учётом фильтра.
 *
 * @return list<array{id:int,title:string,due_date:?string,is_done:int,created_at:string,completed_at:?string}>
 */
function tasksList(PDO $pdo, string $filter): array
{
    $where = match ($filter) {
        'active' => ' WHERE is_done = 0',
        'done' => ' WHERE is_done = 1',
        default => '',
    };

    $sql = 'SELECT id, title, due_date, is_done, created_at, completed_at
            FROM tasks'
        . $where
        . ' ORDER BY is_done ASC, created_at DESC, id DESC';

    /** @var list<array{id:int,title:string,due_date:?string,is_done:int,created_at:string,completed_at:?string}> $tasks */
    $tasks = $pdo->query($sql)->fetchAll();

    return $tasks;
}

/**
 * Счётчики для заголовка и вкладок.
 *
 * @return array{total:int,done:int,active:int}
 */
function tasksStats(PDO $pdo): array
{
    $row = $pdo->query(
        'SELECT COUNT(*) AS total, COALESCE(SUM(is_done), 0) AS done_count FROM tasks'
    )->fetch();

    $total = (int) ($row['total'] ?? 0);
    $done = (int) ($row['done_count'] ?? 0);

    return [
        'total' => $total,
        'done' => $done,
        'active' => $total - $done,
    ];
}

/**
 * Создаёт задачу и возвращает её id.
 */
function taskCreate(PDO $pdo, string $title, ?string $dueDate = null): int
{
    $statement = $pdo->prepare(
        'INSERT INTO tasks (title, due_date) VALUES (:title, :due_date)'
    );
    $statement->execute([
        'title' => $title,
        'due_date' => $dueDate,
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Ставит или снимает отметку выполнения.
 * Возвращает false, если задачи с таким id нет.
 */
function taskSetDone(PDO $pdo, int $id, bool $done): bool
{
    $statement = $pdo->prepare(
        'UPDATE tasks
         SET is_done = :is_done, completed_at = :completed_at
         WHERE id = :id'
    );

    $statement->execute([
        'is_done' => $done ? 1 : 0,
        'completed_at' => $done ? gmdate('Y-m-d H:i:s') : null,
        'id' => $id,
    ]);

    if ($statement->rowCount() > 0) {
        return true;
    }

    // UPDATE мог не изменить строку, если значение уже такое же.
    $check = $pdo->prepare('SELECT 1 FROM tasks WHERE id = :id');
    $check->execute(['id' => $id]);

    return $check->fetchColumn() !== false;
}

/**
 * Удаляет задачу. Возвращает false, если её уже нет.
 */
function taskDelete(PDO $pdo, int $id): bool
{
    $statement = $pdo->prepare('DELETE FROM tasks WHERE id = :id');
    $statement->execute(['id' => $id]);

    return $statement->rowCount() > 0;
}
