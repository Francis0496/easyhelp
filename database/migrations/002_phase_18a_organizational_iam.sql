USE easyhelp_db;

CREATE TABLE IF NOT EXISTS organization_departments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    institution_id INT UNSIGNED NOT NULL,
    parent_department_id INT UNSIGNED NULL,
    code VARCHAR(40) NOT NULL,
    name VARCHAR(150) NOT NULL,
    description VARCHAR(255) NULL,
    status ENUM('ACTIVE', 'SUSPENDED', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_organization_departments_code UNIQUE (institution_id, code),
    CONSTRAINT uq_organization_departments_name UNIQUE (institution_id, name),
    CONSTRAINT fk_organization_departments_institution FOREIGN KEY (institution_id) REFERENCES institutions (id),
    CONSTRAINT fk_organization_departments_parent FOREIGN KEY (parent_department_id) REFERENCES organization_departments (id),
    INDEX idx_organization_departments_status (institution_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS organization_positions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    institution_id INT UNSIGNED NOT NULL,
    department_id INT UNSIGNED NULL,
    code VARCHAR(40) NOT NULL,
    title VARCHAR(150) NOT NULL,
    description VARCHAR(255) NULL,
    status ENUM('ACTIVE', 'SUSPENDED', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_organization_positions_code UNIQUE (institution_id, code),
    CONSTRAINT uq_organization_positions_title UNIQUE (institution_id, department_id, title),
    CONSTRAINT fk_organization_positions_institution FOREIGN KEY (institution_id) REFERENCES institutions (id),
    CONSTRAINT fk_organization_positions_department FOREIGN KEY (department_id) REFERENCES organization_departments (id),
    INDEX idx_organization_positions_status (institution_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_employment_profiles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    institution_id INT UNSIGNED NOT NULL,
    department_id INT UNSIGNED NULL,
    position_id INT UNSIGNED NULL,
    supervisor_user_id BIGINT UNSIGNED NULL,
    employee_number VARCHAR(80) NOT NULL,
    employment_status ENUM('ACTIVE', 'SUSPENDED', 'ON_LEAVE', 'TERMINATED') NOT NULL DEFAULT 'ACTIVE',
    employment_started_on DATE NULL,
    employment_ended_on DATE NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_user_employment_profiles_user UNIQUE (user_id),
    CONSTRAINT uq_user_employment_profiles_employee UNIQUE (institution_id, employee_number),
    CONSTRAINT fk_user_employment_profiles_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_employment_profiles_institution FOREIGN KEY (institution_id) REFERENCES institutions (id),
    CONSTRAINT fk_user_employment_profiles_department FOREIGN KEY (department_id) REFERENCES organization_departments (id),
    CONSTRAINT fk_user_employment_profiles_position FOREIGN KEY (position_id) REFERENCES organization_positions (id),
    CONSTRAINT fk_user_employment_profiles_supervisor FOREIGN KEY (supervisor_user_id) REFERENCES users (id),
    CONSTRAINT fk_user_employment_profiles_creator FOREIGN KEY (created_by) REFERENCES users (id),
    CONSTRAINT chk_user_employment_profiles_dates CHECK (employment_ended_on IS NULL OR employment_started_on IS NULL OR employment_ended_on >= employment_started_on),
    INDEX idx_user_employment_profiles_org_status (institution_id, employment_status),
    INDEX idx_user_employment_profiles_department (department_id, employment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS organization_administrators (
    institution_id INT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    assigned_by BIGINT UNSIGNED NULL,
    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    revoked_at DATETIME NULL,
    PRIMARY KEY (institution_id, user_id),
    CONSTRAINT fk_organization_administrators_institution FOREIGN KEY (institution_id) REFERENCES institutions (id),
    CONSTRAINT fk_organization_administrators_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_organization_administrators_assigner FOREIGN KEY (assigned_by) REFERENCES users (id),
    INDEX idx_organization_administrators_active (institution_id, revoked_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO user_employment_profiles
    (user_id, institution_id, employee_number, employment_status, employment_started_on)
SELECT id, institution_id, CONCAT('LEGACY-', id), 'ACTIVE', DATE(created_at)
FROM users
WHERE institution_id IS NOT NULL AND deleted_at IS NULL;
