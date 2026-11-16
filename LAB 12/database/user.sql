-- Выполнить под root (phpMyAdmin -> вкладка SQL). Пароль замените на свой.
CREATE USER IF NOT EXISTS 'php_app'@'localhost' IDENTIFIED BY 'change_me';
GRANT SELECT, INSERT, UPDATE, DELETE ON php_course.* TO 'php_app'@'localhost';
FLUSH PRIVILEGES;
