<?php

declare(strict_types=1);

if (!defined('APP_BOOT')) {
    exit;
}

$filterLabels = [
    'all' => 'Все',
    'active' => 'Активные',
    'done' => 'Выполненные',
];

$counts = [
    'all' => (int) $stats['total'],
    'active' => (int) $stats['active'],
    'done' => (int) $stats['done'],
];

$csrf = csrfToken();
$filter = $filter ?? 'all';
$errors = $errors ?? [];
$oldTitle = $oldTitle ?? '';
$oldDueDate = $oldDueDate ?? '';
$flash = $flash ?? [];
$visibleCount = count($tasks);
?>
<div class="panel__inner">
    <?php if ($flash !== []): ?>
        <div class="alerts">
            <?php foreach ($flash as $message): ?>
                <?php $type = ($message['type'] ?? '') === 'success' ? 'success' : 'error'; ?>
                <p class="alert alert--<?= $type ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
                    <span class="alert__icon" aria-hidden="true"><?= $type === 'success' ? '✓' : '!' ?></span>
                    <span><?= e((string) $message['message']) ?></span>
                </p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form class="task-form" method="post" action="index.php">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="filter" value="<?= e($filter) ?>">

        <div class="task-form__field">
            <label class="field-label" for="title">Задача</label>
            <input
                class="input"
                id="title"
                type="text"
                name="title"
                value="<?= e($oldTitle) ?>"
                maxlength="<?= TASK_TITLE_MAX ?>"
                placeholder="Что нужно сделать?"
                autocomplete="off"
                <?= $errors !== [] ? 'aria-invalid="true" aria-describedby="form-error"' : '' ?>
                required
            >
        </div>

        <div class="task-form__due">
            <label class="field-label" for="due_date">Срок</label>
            <input
                class="input input--date"
                id="due_date"
                type="date"
                name="due_date"
                value="<?= e($oldDueDate) ?>"
                min="<?= e(todayDate()) ?>"
                title="Дата, к которой задача должна быть выполнена"
                <?= $errors !== [] ? 'aria-invalid="true" aria-describedby="form-error"' : '' ?>
            >
        </div>

        <button class="button-primary" type="submit">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
                 stroke-linecap="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            <span>Добавить</span>
        </button>
    </form>

    <?php if ($errors !== []): ?>
        <div class="field-error field-error--form" id="form-error" role="alert">
            <?php foreach ($errors as $error): ?>
                <span><?= e($error) ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="toolbar">
        <nav class="filters" aria-label="Фильтр задач">
            <?php foreach ($filterLabels as $key => $label): ?>
                <?php $isActive = $key === $filter; ?>
                <a
                    class="filter<?= $isActive ? ' is-active' : '' ?>"
                    href="<?= e(filterUrl($key)) ?>"
                    <?= $isActive ? 'aria-current="page"' : '' ?>
                >
                    <span><?= e($label) ?></span>
                    <span class="filter__count"><?= $counts[$key] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <p class="toolbar__hint">Сначала активные</p>
    </div>

    <div class="list-heading">
        <h2 id="tasks-title">Задачи</h2>
        <?php if ($stats['total'] > 0): ?>
            <span class="list-heading__meta">Показано: <?= $visibleCount ?> из <?= (int) $stats['total'] ?></span>
        <?php endif; ?>
    </div>

    <?php if ($tasks === []): ?>
        <div class="empty">
            <span class="empty__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 4h6a1 1 0 0 1 1 1v1H8V5a1 1 0 0 1 1-1Z"/>
                    <path d="M8 6H6a1 1 0 0 0-1 1v13a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1h-2"/>
                    <path d="m9 13 2 2 4-4"/>
                </svg>
            </span>
            <?php if ($stats['total'] === 0): ?>
                <h2>Пока нет задач</h2>
                <p>Добавьте первую задачу в поле выше — и она появится здесь.</p>
            <?php else: ?>
                <h2>Здесь пусто</h2>
                <p>
                    <?= $filter === 'active'
                        ? 'Все задачи уже выполнены.'
                        : 'Выполненных задач пока нет.' ?>
                </p>
                <p><a href="index.php">Показать все задачи</a></p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="tasks-table" aria-labelledby="tasks-title">
                <thead>
                    <tr>
                        <th scope="col">Задача</th>
                        <th scope="col" class="col-date">Срок</th>
                        <th scope="col" class="col-date">Выполнено</th>
                        <th scope="col" class="col-actions">
                            <span class="sr-only">Действия</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tasks as $task): ?>
                        <?php
                        $isDone = (int) $task['is_done'] === 1;
                        $title = (string) $task['title'];
                        $dueDate = (string) ($task['due_date'] ?? '');
                        $completedAt = (string) ($task['completed_at'] ?? '');
                        $overdue = isTaskOverdue($dueDate !== '' ? $dueDate : null, $isDone);
                        ?>
                        <tr class="task<?= $isDone ? ' is-done' : '' ?>">
                            <td class="task__main-cell">
                                <div class="task__main">
                                    <form method="post" action="index.php">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="filter" value="<?= e($filter) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
                                        <input type="hidden" name="done" value="<?= $isDone ? '0' : '1' ?>">
                                        <button
                                            class="task-toggle"
                                            type="submit"
                                            aria-pressed="<?= $isDone ? 'true' : 'false' ?>"
                                            aria-label="<?= $isDone ? 'Снять отметку' : 'Отметить выполненной' ?>: <?= e($title) ?>"
                                            title="<?= $isDone ? 'Вернуть в работу' : 'Отметить выполненной' ?>"
                                        >
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"
                                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M20 6 9 17l-5-5"/>
                                            </svg>
                                        </button>
                                    </form>

                                    <span class="task__title"><?= e($title) ?></span>
                                </div>
                            </td>

                            <td class="task__due-cell">
                                <?php if ($dueDate !== ''): ?>
                                    <time
                                        class="task__date<?= $overdue ? ' is-overdue' : '' ?>"
                                        datetime="<?= e($dueDate) ?>"
                                        title="Срок: <?= e(formatShortDate($dueDate)) ?>"
                                    ><?= e(formatShortDate($dueDate)) ?></time>
                                    <?php if ($overdue): ?>
                                        <span class="task__note">просрочено</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="task__empty" aria-label="Без срока">—</span>
                                <?php endif; ?>
                            </td>

                            <td class="task__completed-cell">
                                <?php if ($completedAt !== ''): ?>
                                    <time
                                        class="task__date"
                                        datetime="<?= e(str_replace(' ', 'T', $completedAt)) ?>"
                                        title="Выполнена: <?= e(formatShortDate($completedAt)) ?>"
                                    ><?= e(formatShortDate($completedAt)) ?></time>
                                <?php else: ?>
                                    <span class="task__empty" aria-label="Ещё не выполнена">—</span>
                                <?php endif; ?>
                            </td>

                            <td class="task__actions-cell">
                                <form method="post" action="index.php" data-confirm="Удалить эту задачу?">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="filter" value="<?= e($filter) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
                                    <button
                                        class="task__delete"
                                        type="submit"
                                        aria-label="Удалить задачу: <?= e($title) ?>"
                                        title="Удалить"
                                    >
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3 6h18"/>
                                            <path d="M8 6V4h8v2"/>
                                            <path d="m19 6-1 14H6L5 6"/>
                                            <path d="M10 11v5M14 11v5"/>
                                        </svg>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
