-- KSL Library Portal - full schema for a fresh install.
-- Usage:  mysql -u root -p < database/schema.sql
--         php admin/create_admin.php <username>

CREATE DATABASE IF NOT EXISTS library CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE library;

CREATE TABLE IF NOT EXISTS uploads (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(255) NOT NULL,
    description  TEXT NULL,
    theme        VARCHAR(100) NULL,
    newspaper    VARCHAR(100) NULL,
    author       VARCHAR(150) NULL,
    upload_date  DATE NOT NULL,
    file_path    TEXT NOT NULL,
    views        INT UNSIGNED NOT NULL DEFAULT 0,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_theme (theme),
    KEY idx_newspaper (newspaper),
    KEY idx_upload_date (upload_date),
    FULLTEXT KEY ft_search (title, description, author)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS registration (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username  VARCHAR(100) NOT NULL UNIQUE,
    password  VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ip            VARCHAR(45) NOT NULL,
    username      VARCHAR(100) NOT NULL,
    attempted_at  DATETIME NOT NULL,
    KEY idx_ip_time (ip, attempted_at),
    KEY idx_user_time (username, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
