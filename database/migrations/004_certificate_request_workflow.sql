-- Additive, repeatable migration for MariaDB 10.4. Existing requests are retained.
ALTER TABLE certificate_requests
    ADD COLUMN IF NOT EXISTS subject_name VARCHAR(200) NULL AFTER certificate_type,
    ADD COLUMN IF NOT EXISTS registration_reference VARCHAR(40) NULL AFTER subject_name,
    ADD COLUMN IF NOT EXISTS certificate_id BIGINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS fulfilled_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS collected_at DATETIME NULL;

-- The CLI installer adds the foreign key only when it is absent.
-- Existing requests.manage grants control access; no permissions are broadened.
