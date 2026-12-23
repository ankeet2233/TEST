-- Upgrade 2: user roles, audit log, OCR text and uploader tracking.
-- Run AFTER migrate_existing.sql (or on a database created from the
-- previous schema.sql):
--     mysql -u root -p library < database/migrate_002_roles_ocr_thumbs.sql
-- Back up the database first.

-- Existing accounts keep full access: they become "admin".
ALTER TABLE registration
    ADD COLUMN role VARCHAR(10) NOT NULL DEFAULT 'admin' AFTER password,
    ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ADD COLUMN last_login_at DATETIME NULL;
-- New accounts default to the least privileged role.
ALTER TABLE registration ALTER COLUMN role SET DEFAULT 'viewer';

ALTER TABLE uploads
    ADD COLUMN ocr_text MEDIUMTEXT NULL,
    ADD COLUMN ocr_status VARCHAR(12) NOT NULL DEFAULT 'pending',
    ADD COLUMN ocr_updated_at DATETIME NULL,
    ADD COLUMN created_by INT UNSIGNED NULL,
    ADD COLUMN updated_by INT UNSIGNED NULL,
    ADD KEY idx_ocr_status (ocr_status);

CREATE TABLE IF NOT EXISTS audit_log (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NULL,
    username     VARCHAR(100) NOT NULL,
    action       VARCHAR(40) NOT NULL,
    document_id  INT UNSIGNED NULL,
    summary      VARCHAR(500) NOT NULL DEFAULT '',
    details      TEXT NULL,
    ip           VARCHAR(45) NOT NULL DEFAULT '',
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_created (created_at),
    KEY idx_user (user_id),
    KEY idx_action (action),
    KEY idx_document (document_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Usernames must be unique. If this last statement fails, you have duplicate
-- usernames: delete the extra rows from `registration` and run it again.
ALTER TABLE registration ADD UNIQUE KEY uq_username (username);
