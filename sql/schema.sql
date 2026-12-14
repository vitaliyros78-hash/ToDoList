-- Схема базы данных проекта «Список задач».
--
-- Этот файл применяется автоматически установщиком (install.php) при первом
-- открытии сайта. Его же можно импортировать вручную через mysql/phpMyAdmin.
--
-- Демонстрационные данные находятся в отдельном файле sql/demo.sql.
-- Он необязателен: без него сайт запустится с пустым списком.
--
-- Файл не создаёт базу данных: выберите её при импорте или создайте
-- в панели хостинга. Установщик создаёт базу сам, если у пользователя
-- есть право CREATE DATABASE.
--
-- Пример локальной установки:
--   mysql -h 127.0.0.1 -u root -p123 -e "CREATE DATABASE IF NOT EXISTS todo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
--   mysql -h 127.0.0.1 -u root -p123 todo < sql/schema.sql

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS tasks (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title        VARCHAR(255) NOT NULL,
    due_date     DATE         NULL DEFAULT NULL,
    is_done      TINYINT(1)   NOT NULL DEFAULT 0,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME     NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_tasks_done_created (is_done, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
