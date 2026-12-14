<?php

declare(strict_types=1);

if (!defined('APP_BOOT')) {
    exit;
}

$pageTitle = $pageTitle ?? 'Список задач';
$total = (int) ($stats['total'] ?? 0);
$done = (int) ($stats['done'] ?? 0);
$active = (int) ($stats['active'] ?? 0);
$percent = (int) ($percent ?? 0);

if ($total === 0) {
    $statsHint = 'Пока ни одной задачи';
} elseif ($active === 0) {
    $statsHint = 'Все задачи выполнены — отлично!';
} else {
    $statsHint = 'Осталось: ' . $active;
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="assets/app.js" defer></script>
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
                <h1><?= e($pageTitle) ?></h1>
                <p>Добавляйте задачи, отмечайте выполненное и удаляйте лишнее.</p>
            </div>
        </div>

        <section class="stats" aria-label="Прогресс выполнения">
            <div class="stats__row">
                <span>Выполнено</span>
                <span class="stats__value"><strong><?= $done ?></strong> из <?= $total ?></span>
            </div>
            <div
                class="progress"
                role="progressbar"
                aria-label="Доля выполненных задач"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-valuenow="<?= $percent ?>"
            >
                <span class="progress__bar" style="width: <?= $percent ?>%"></span>
            </div>
            <p class="stats__hint"><?= e($statsHint) ?></p>
        </section>
    </header>

    <main class="panel">
        <?= $content ?>
    </main>

    <footer class="page-footer">
        <p>Список задач · PHP + MySQL</p>
    </footer>
</div>
</body>
</html>
