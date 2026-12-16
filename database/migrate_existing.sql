-- Upgrade an EXISTING `library` database (created before this update).
-- Safe to run once:  mysql -u root -p library < database/migrate_existing.sql

ALTER TABLE uploads
    ADD COLUMN description TEXT NULL AFTER title,
    ADD COLUMN views INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ADD COLUMN updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    ADD KEY idx_theme (theme),
    ADD KEY idx_newspaper (newspaper),
    ADD KEY idx_upload_date (upload_date),
    ADD FULLTEXT KEY ft_search (title, description, author);

-- Make the existing "Himalayan Times" uploads match the public filter value
UPDATE uploads SET newspaper = 'The Himalayan Times' WHERE newspaper = 'Himalayan Times';

CREATE TABLE IF NOT EXISTS login_attempts (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ip            VARCHAR(45) NOT NULL,
    username      VARCHAR(100) NOT NULL,
    attempted_at  DATETIME NOT NULL,
    KEY idx_ip_time (ip, attempted_at),
    KEY idx_user_time (username, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
