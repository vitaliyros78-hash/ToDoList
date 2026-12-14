<?php

declare(strict_types=1);

if (!defined('APP_BOOT')) {
    exit;
}

$host = (string) ($db['host'] ?? '');
$port = (int) ($db['port'] ?? 3306);
$name = (string) ($db['name'] ?? '');
$mode = $mode ?? 'demo';
$error = $error ?? '';
$errorDetails = $errorDetails ?? '';
$flash = $flash ?? [];
$installable = $installable ?? false;

$headline = match ($status) {
    'no_db' => 'База данных ещё не создана',
    'no_table' => 'Сайт ещё не установлен',
    default => 'Нет подключения к базе данных',
};

$message = match ($status) {
    'no_db' => 'База данных «' . $name . '» не найдена. При установке сайт попробует создать её и таблицу задач. '
        . 'Если у пользователя нет прав на создание баз, создайте базу в панели хостинга и обновите страницу.',
    'no_table' => 'Подключение к базе «' . $name . '» установлено, но таблицы tasks пока нет. '
        . 'Установщик создаст её и применит структуру из sql/schema.sql.',
    default => 'Проверьте параметры подключения в config.php: host, port, имя базы, пользователя и пароль. '
        . 'После исправления обновите страницу.',
};
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Установка — Список задач</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="page">
    <header class="page-header">
        <div class="brand">
            <span class="brand__logo" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 6 9 17l-5-5"/>
                </svg>
            </span>
            <div class="brand__text">
                <h1>Список задач</h1>
                <p>Первый запуск</p>
            </div>
        </div>
    </header>

    <main class="panel">
        <div class="panel__inner install">
            <div class="install-head">
                <span class="install-head__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                         stroke-linecap="round" stroke-linejoin="round">
                        <ellipse cx="12" cy="6" rx="8" ry="3"/>
                        <path d="M4 6v6c0 1.7 3.6 3 8 3s8-1.3 8-3V6"/>
                        <path d="M4 12v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>
                    </svg>
                </span>
                <div>
                    <h2><?= e($headline) ?></h2>
                    <p class="install-head__sub">Соединение: <?= e($host) ?>:<?= $port ?> · база «<?= e($name) ?>»</p>
                </div>
            </div>

            <?php foreach ($flash as $messageFlash): ?>
                <?php $flashType = ($messageFlash['type'] ?? '') === 'success' ? 'success' : 'error'; ?>
                <p class="alert alert--<?= $flashType ?>" role="<?= $flashType === 'error' ? 'alert' : 'status' ?>">
                    <span class="alert__icon" aria-hidden="true"><?= $flashType === 'success' ? '✓' : '!' ?></span>
                    <span><?= e((string) $messageFlash['message']) ?></span>
                </p>
            <?php endforeach; ?>

            <?php if ($error !== ''): ?>
                <p class="alert alert--error" role="alert">
                    <span class="alert__icon" aria-hidden="true">!</span>
                    <span><?= e($error) ?></span>
                </p>
            <?php endif; ?>

            <p class="install-note"><?= e($message) ?></p>

            <?php if ($installable): ?>
                <form method="post" action="install.php">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

                    <fieldset class="install-options">
                        <legend class="sr-only">Что установить</legend>

                        <label class="install-option">
                            <input type="radio" name="mode" value="demo" <?= $mode === 'demo' ? 'checked' : '' ?>>
                            <span class="install-option__body">
                                <span class="install-option__title">С демо-данными</span>
                                <span class="install-option__text">
                                    Пять задач: активные, выполненные и одна просроченная.
                                    Сразу видно, как выглядят фильтры, сроки и прогресс.
                                </span>
                            </span>
                        </label>

                        <label class="install-option">
                            <input type="radio" name="mode" value="clean" <?= $mode === 'clean' ? 'checked' : '' ?>>
                            <span class="install-option__body">
                                <span class="install-option__title">Чистая база</span>
                                <span class="install-option__text">
                                    Только структура таблицы задач. Сайт откроется
                                    с пустым списком.
                                </span>
                            </span>
                        </label>
                    </fieldset>

                    <div class="install-actions">
                        <button class="button-primary" type="submit">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 3v12"/>
                                <path d="m7 10 5 5 5-5"/>
                                <path d="M4 19h16"/>
                            </svg>
                            <span>Установить</span>
                        </button>
                    </div>

                    <p class="install-hint">
                        Установка выполняется один раз. После неё эта страница закроется,
                        а данные будут храниться в MySQL.
                    </p>
                </form>
            <?php endif; ?>

            <?php if ($errorDetails !== ''): ?>
                <details class="install-details">
                    <summary>Технические подробности</summary>
                    <pre><?= e($errorDetails) ?></pre>
                </details>
            <?php endif; ?>
        </div>
    </main>

    <footer class="page-footer">
        <p>Список задач · PHP + MySQL</p>
    </footer>
</div>
</body>
</html>
