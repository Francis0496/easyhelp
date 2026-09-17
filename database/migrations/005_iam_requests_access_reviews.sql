-- Migration 005: IAM governance tables
-- Adds iam_requests for departmental account-change requests
-- Adds access_reviews for periodic access-review campaigns
-- Additive and repeatable via IF NOT EXISTS

CREATE TABLE IF NOT EXISTS iam_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_type ENUM('CREATE','MODIFY','SUSPEND','REACTIVATE','TERMINATE') NOT NULL,
    institution_id INT UNSIGNED NOT NULL,
    target_user_id BIGINT UNSIGNED NULL,
    requested_by BIGINT UNSIGNED NOT NULL,
    request_data JSON NOT NULL,
    justification VARCHAR(1000) NOT NULL,
    status ENUM('PENDING','APPROVED','REJECTED','CANCELLED') NOT NULL DEFAULT 'PENDING',
    reviewed_by BIGINT UNSIGNED NULL,
    review_notes VARCHAR(1000) NULL,
    reviewed_at DATETIME NULL,
    executed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_iam_requests_institution FOREIGN KEY (institution_id) REFERENCES institutions (id),
    CONSTRAINT fk_iam_requests_target_user FOREIGN KEY (target_user_id) REFERENCES users (id),
    CONSTRAINT fk_iam_requests_requested_by FOREIGN KEY (requested_by) REFERENCES users (id),
    CONSTRAINT fk_iam_requests_reviewed_by FOREIGN KEY (reviewed_by) REFERENCES users (id),
    INDEX idx_iam_requests_institution_status (institution_id, status),
    INDEX idx_iam_requests_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS access_reviews (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_name VARCHAR(200) NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    institution_id INT UNSIGNED NOT NULL,
    reviewer_id BIGINT UNSIGNED NOT NULL,
    `current_role` VARCHAR(120) NULL,
    current_permissions TEXT NULL,
    decision ENUM('PENDING','CONFIRMED','REVOKE_REQUESTED','MODIFY_REQUESTED') NOT NULL DEFAULT 'PENDING',
    decision_notes VARCHAR(1000) NULL,
    decided_at DATETIME NULL,
    due_date DATE NOT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_access_reviews_campaign_user UNIQUE (campaign_name, user_id),
    CONSTRAINT fk_access_reviews_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_access_reviews_institution FOREIGN KEY (institution_id) REFERENCES institutions (id),
    CONSTRAINT fk_access_reviews_reviewer FOREIGN KEY (reviewer_id) REFERENCES users (id),
    CONSTRAINT fk_access_reviews_creator FOREIGN KEY (created_by) REFERENCES users (id),
    INDEX idx_access_reviews_reviewer_decision (reviewer_id, decision),
    INDEX idx_access_reviews_institution_decision (institution_id, decision)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
