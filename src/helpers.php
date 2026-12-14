<?php

declare(strict_types=1);

if (!defined('APP_BOOT')) {
    exit;
}

/**
 * Экранирование значения для вывода в HTML.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Редирект после обработки POST (Post/Redirect/Get).
 */
function redirect(string $location): void
{
    header('Location: ' . $location, true, 303);
    exit;
}

/**
 * Ссылка на страницу с сохранением текущего фильтра.
 */
function filterUrl(string $filter): string
{
    return $filter === 'all' ? 'index.php' : 'index.php?filter=' . rawurlencode($filter);
}

/**
 * Дата в формате дд.мм.гггг (принимает DATE и DATETIME).
 */
function formatShortDate(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }

    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        substr($value, 0, 10),
        new DateTimeZone('UTC')
    );

    return $date === false ? '' : $date->format('d.m.Y');
}

/**
 * CSRF-токен текущей сессии.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Проверка CSRF-токена, пришедшего из формы.
 */
function csrfIsValid(?string $token): bool
{
    $expected = $_SESSION['csrf_token'] ?? '';

    return $expected !== '' && is_string($token) && hash_equals($expected, $token);
}

/**
 * Сообщение для показа после редиректа.
 */
function addFlash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Забирает накопленные сообщения и очищает хранилище.
 *
 * @return list<array{type:string,message:string}>
 */
function takeFlash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return is_array($messages) ? $messages : [];
}
