-- EasyHelp Phase 2 database schema
-- Target: MariaDB 10.4.x / InnoDB / utf8mb4

CREATE DATABASE IF NOT EXISTS easyhelp_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE easyhelp_db;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS districts (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL,
    name VARCHAR(100) NOT NULL,
    province VARCHAR(100) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_districts_code UNIQUE (code),
    CONSTRAINT uq_districts_name UNIQUE (name),
    CONSTRAINT chk_districts_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chiefdoms (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    district_id SMALLINT UNSIGNED NOT NULL,
    code VARCHAR(20) NOT NULL,
    name VARCHAR(120) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_chiefdoms_code UNIQUE (code),
    CONSTRAINT uq_chiefdoms_district_name UNIQUE (district_id, name),
    CONSTRAINT fk_chiefdoms_district FOREIGN KEY (district_id) REFERENCES districts (id),
    CONSTRAINT chk_chiefdoms_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS towns (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chiefdom_id SMALLINT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_towns_chiefdom_name UNIQUE (chiefdom_id, name),
    CONSTRAINT fk_towns_chiefdom FOREIGN KEY (chiefdom_id) REFERENCES chiefdoms (id),
    CONSTRAINT chk_towns_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS institutions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL,
    name VARCHAR(180) NOT NULL,
    institution_type ENUM('REGISTRY', 'HEALTH_FACILITY', 'GOVERNMENT_AGENCY', 'STATISTICS', 'OTHER') NOT NULL,
    district_id SMALLINT UNSIGNED NULL,
    address_line VARCHAR(255) NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(254) NULL,
    status ENUM('ACTIVE', 'SUSPENDED', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_institutions_code UNIQUE (code),
    CONSTRAINT uq_institutions_name UNIQUE (name),
    CONSTRAINT fk_institutions_district FOREIGN KEY (district_id) REFERENCES districts (id),
    INDEX idx_institutions_type_status (institution_type, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS government_agencies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    institution_id INT UNSIGNED NOT NULL,
    contact_name VARCHAR(160) NULL,
    contact_email VARCHAR(254) NULL,
    verification_purpose VARCHAR(255) NOT NULL,
    status ENUM('ACTIVE', 'SUSPENDED', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_government_agencies_institution UNIQUE (institution_id),
    CONSTRAINT fk_government_agencies_institution FOREIGN KEY (institution_id) REFERENCES institutions (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS health_facilities (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    institution_id INT UNSIGNED NOT NULL,
    facility_code VARCHAR(40) NOT NULL,
    facility_type ENUM('HOSPITAL', 'CLINIC', 'COMMUNITY_HEALTH_CENTRE', 'MATERNITY_CENTRE', 'OTHER') NOT NULL,
    chiefdom_id SMALLINT UNSIGNED NULL,
    town_id INT UNSIGNED NULL,
    status ENUM('ACTIVE', 'SUSPENDED', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_health_facilities_institution UNIQUE (institution_id),
    CONSTRAINT uq_health_facilities_code UNIQUE (facility_code),
    CONSTRAINT fk_health_facilities_institution FOREIGN KEY (institution_id) REFERENCES institutions (id),
    CONSTRAINT fk_health_facilities_chiefdom FOREIGN KEY (chiefdom_id) REFERENCES chiefdoms (id),
    CONSTRAINT fk_health_facilities_town FOREIGN KEY (town_id) REFERENCES towns (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roles (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    display_name VARCHAR(120) NOT NULL,
    description VARCHAR(255) NULL,
    is_system TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_roles_name UNIQUE (name),
    CONSTRAINT chk_roles_system CHECK (is_system IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    module VARCHAR(60) NOT NULL,
    description VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_permissions_name UNIQUE (name),
    INDEX idx_permissions_module (module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
    role_id SMALLINT UNSIGNED NOT NULL,
    permission_id SMALLINT UNSIGNED NOT NULL,
    granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_role_permissions_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE,
    CONSTRAINT fk_role_permissions_permission FOREIGN KEY (permission_id) REFERENCES permissions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    institution_id INT UNSIGNED NULL,
    username VARCHAR(80) NOT NULL,
    email VARCHAR(254) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    phone VARCHAR(30) NULL,
    status ENUM('PENDING', 'ACTIVE', 'LOCKED', 'SUSPENDED', 'DISABLED') NOT NULL DEFAULT 'PENDING',
    failed_login_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until DATETIME NULL,
    last_login_at DATETIME NULL,
    password_changed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    CONSTRAINT uq_users_username UNIQUE (username),
    CONSTRAINT uq_users_email UNIQUE (email),
    CONSTRAINT fk_users_institution FOREIGN KEY (institution_id) REFERENCES institutions (id),
    INDEX idx_users_status (status),
    INDEX idx_users_name (last_name, first_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_roles (
    user_id BIGINT UNSIGNED NOT NULL,
    role_id SMALLINT UNSIGNED NOT NULL,
    assigned_by BIGINT UNSIGNED NULL,
    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, role_id),
    CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_roles_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_roles_assigner FOREIGN KEY (assigned_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_districts (
    user_id BIGINT UNSIGNED NOT NULL,
    district_id SMALLINT UNSIGNED NOT NULL,
    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, district_id),
    CONSTRAINT fk_user_districts_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_districts_district FOREIGN KEY (district_id) REFERENCES districts (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_health_facilities (
    user_id BIGINT UNSIGNED NOT NULL,
    health_facility_id INT UNSIGNED NOT NULL,
    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, health_facility_id),
    CONSTRAINT fk_user_facilities_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_facilities_facility FOREIGN KEY (health_facility_id) REFERENCES health_facilities (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_government_agencies (
    user_id BIGINT UNSIGNED NOT NULL,
    government_agency_id INT UNSIGNED NOT NULL,
    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, government_agency_id),
    CONSTRAINT fk_user_agencies_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_agencies_agency FOREIGN KEY (government_agency_id) REFERENCES government_agencies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS citizens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    citizen_number VARCHAR(40) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100) NULL,
    last_name VARCHAR(100) NOT NULL,
    sex ENUM('MALE', 'FEMALE', 'INTERSEX', 'NOT_STATED') NOT NULL,
    date_of_birth DATE NULL,
    date_of_birth_precision ENUM('EXACT', 'MONTH', 'YEAR', 'ESTIMATED', 'UNKNOWN') NOT NULL DEFAULT 'EXACT',
    district_id SMALLINT UNSIGNED NULL,
    chiefdom_id SMALLINT UNSIGNED NULL,
    town_id INT UNSIGNED NULL,
    nationality VARCHAR(100) NOT NULL DEFAULT 'Sierra Leonean',
    marital_status ENUM('SINGLE', 'MARRIED', 'DIVORCED', 'WIDOWED', 'SEPARATED', 'NOT_STATED') NULL,
    occupation VARCHAR(150) NULL,
    deceased_at DATETIME NULL,
    status ENUM('ACTIVE', 'DECEASED', 'DUPLICATE_REVIEW', 'ARCHIVED') NOT NULL DEFAULT 'ACTIVE',
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_citizens_number UNIQUE (citizen_number),
    CONSTRAINT fk_citizens_district FOREIGN KEY (district_id) REFERENCES districts (id),
    CONSTRAINT fk_citizens_chiefdom FOREIGN KEY (chiefdom_id) REFERENCES chiefdoms (id),
    CONSTRAINT fk_citizens_town FOREIGN KEY (town_id) REFERENCES towns (id),
    CONSTRAINT fk_citizens_creator FOREIGN KEY (created_by) REFERENCES users (id),
    CONSTRAINT chk_citizens_deceased_state CHECK (
        (status = 'DECEASED' AND deceased_at IS NOT NULL)
        OR (status <> 'DECEASED')
    ),
    INDEX idx_citizens_name_dob (last_name, first_name, date_of_birth),
    INDEX idx_citizens_location (district_id, chiefdom_id),
    INDEX idx_citizens_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS citizen_relationships (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    citizen_id BIGINT UNSIGNED NOT NULL,
    related_citizen_id BIGINT UNSIGNED NOT NULL,
    relationship_type ENUM('PARENT', 'CHILD', 'SPOUSE', 'GUARDIAN', 'DEPENDANT', 'OTHER') NOT NULL,
    valid_from DATE NULL,
    valid_to DATE NULL,
    status ENUM('ACTIVE', 'ENDED', 'DISPUTED', 'ARCHIVED') NOT NULL DEFAULT 'ACTIVE',
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_citizen_relationship UNIQUE (citizen_id, related_citizen_id, relationship_type),
    CONSTRAINT fk_relationships_citizen FOREIGN KEY (citizen_id) REFERENCES citizens (id),
    CONSTRAINT fk_relationships_related FOREIGN KEY (related_citizen_id) REFERENCES citizens (id),
    CONSTRAINT fk_relationships_creator FOREIGN KEY (created_by) REFERENCES users (id),
    CONSTRAINT chk_relationships_distinct CHECK (citizen_id <> related_citizen_id),
    CONSTRAINT chk_relationships_dates CHECK (valid_to IS NULL OR valid_from IS NULL OR valid_to >= valid_from),
    INDEX idx_relationships_related (related_citizen_id, relationship_type, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS informants (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    citizen_id BIGINT UNSIGNED NULL,
    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100) NULL,
    last_name VARCHAR(100) NOT NULL,
    relationship_to_subject VARCHAR(100) NOT NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(254) NULL,
    address_line VARCHAR(255) NULL,
    identity_document_type VARCHAR(80) NULL,
    identity_document_last_four CHAR(4) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_informants_citizen FOREIGN KEY (citizen_id) REFERENCES citizens (id),
    INDEX idx_informants_name (last_name, first_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS birth_notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    notification_number VARCHAR(40) NOT NULL,
    health_facility_id INT UNSIGNED NULL,
    district_id SMALLINT UNSIGNED NOT NULL,
    chiefdom_id SMALLINT UNSIGNED NULL,
    town_id INT UNSIGNED NULL,
    child_first_name VARCHAR(100) NULL,
    child_middle_name VARCHAR(100) NULL,
    child_last_name VARCHAR(100) NULL,
    child_sex ENUM('MALE', 'FEMALE', 'INTERSEX', 'NOT_STATED') NOT NULL,
    birth_date DATE NOT NULL,
    birth_time TIME NULL,
    place_of_birth VARCHAR(180) NOT NULL,
    birth_type ENUM('SINGLE', 'TWIN', 'TRIPLET', 'OTHER_MULTIPLE', 'NOT_STATED') NOT NULL DEFAULT 'SINGLE',
    multiple_birth_order TINYINT UNSIGNED NULL,
    mother_citizen_id BIGINT UNSIGNED NULL,
    father_citizen_id BIGINT UNSIGNED NULL,
    informant_id BIGINT UNSIGNED NOT NULL,
    status ENUM('DRAFT', 'SUBMITTED', 'CORRECTION_REQUESTED', 'ACCEPTED', 'REJECTED', 'ARCHIVED') NOT NULL DEFAULT 'DRAFT',
    submitted_by BIGINT UNSIGNED NOT NULL,
    submitted_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_birth_notifications_number UNIQUE (notification_number),
    CONSTRAINT fk_birth_notifications_facility FOREIGN KEY (health_facility_id) REFERENCES health_facilities (id),
    CONSTRAINT fk_birth_notifications_district FOREIGN KEY (district_id) REFERENCES districts (id),
    CONSTRAINT fk_birth_notifications_chiefdom FOREIGN KEY (chiefdom_id) REFERENCES chiefdoms (id),
    CONSTRAINT fk_birth_notifications_town FOREIGN KEY (town_id) REFERENCES towns (id),
    CONSTRAINT fk_birth_notifications_mother FOREIGN KEY (mother_citizen_id) REFERENCES citizens (id),
    CONSTRAINT fk_birth_notifications_father FOREIGN KEY (father_citizen_id) REFERENCES citizens (id),
    CONSTRAINT fk_birth_notifications_informant FOREIGN KEY (informant_id) REFERENCES informants (id),
    CONSTRAINT fk_birth_notifications_submitter FOREIGN KEY (submitted_by) REFERENCES users (id),
    CONSTRAINT chk_birth_notifications_submission CHECK (
        (status = 'DRAFT' AND submitted_at IS NULL) OR status <> 'DRAFT'
    ),
    CONSTRAINT chk_birth_notifications_multiple_order CHECK (
        multiple_birth_order IS NULL OR multiple_birth_order BETWEEN 1 AND 9
    ),
    INDEX idx_birth_notifications_workflow (district_id, status, birth_date),
    INDEX idx_birth_notifications_facility (health_facility_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS birth_records (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    registration_number VARCHAR(40) NOT NULL,
    birth_notification_id BIGINT UNSIGNED NULL,
    child_citizen_id BIGINT UNSIGNED NOT NULL,
    mother_citizen_id BIGINT UNSIGNED NULL,
    father_citizen_id BIGINT UNSIGNED NULL,
    informant_id BIGINT UNSIGNED NOT NULL,
    district_id SMALLINT UNSIGNED NOT NULL,
    chiefdom_id SMALLINT UNSIGNED NULL,
    town_id INT UNSIGNED NULL,
    health_facility_id INT UNSIGNED NULL,
    birth_date DATE NOT NULL,
    birth_time TIME NULL,
    place_of_birth VARCHAR(180) NOT NULL,
    birth_type ENUM('SINGLE', 'TWIN', 'TRIPLET', 'OTHER_MULTIPLE', 'NOT_STATED') NOT NULL DEFAULT 'SINGLE',
    multiple_birth_order TINYINT UNSIGNED NULL,
    registration_date DATE NOT NULL,
    status ENUM('DRAFT', 'SUBMITTED', 'UNDER_REVIEW', 'APPROVED', 'REJECTED', 'CORRECTION_REQUESTED', 'CERTIFICATE_ISSUED', 'ARCHIVED') NOT NULL DEFAULT 'DRAFT',
    registrar_id BIGINT UNSIGNED NOT NULL,
    approved_by BIGINT UNSIGNED NULL,
    approved_at DATETIME NULL,
    rejection_reason VARCHAR(500) NULL,
    version_number INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_birth_records_number UNIQUE (registration_number),
    CONSTRAINT uq_birth_records_notification UNIQUE (birth_notification_id),
    CONSTRAINT uq_birth_records_child UNIQUE (child_citizen_id),
    CONSTRAINT fk_birth_records_notification FOREIGN KEY (birth_notification_id) REFERENCES birth_notifications (id),
    CONSTRAINT fk_birth_records_child FOREIGN KEY (child_citizen_id) REFERENCES citizens (id),
    CONSTRAINT fk_birth_records_mother FOREIGN KEY (mother_citizen_id) REFERENCES citizens (id),
    CONSTRAINT fk_birth_records_father FOREIGN KEY (father_citizen_id) REFERENCES citizens (id),
    CONSTRAINT fk_birth_records_informant FOREIGN KEY (informant_id) REFERENCES informants (id),
    CONSTRAINT fk_birth_records_district FOREIGN KEY (district_id) REFERENCES districts (id),
    CONSTRAINT fk_birth_records_chiefdom FOREIGN KEY (chiefdom_id) REFERENCES chiefdoms (id),
    CONSTRAINT fk_birth_records_town FOREIGN KEY (town_id) REFERENCES towns (id),
    CONSTRAINT fk_birth_records_facility FOREIGN KEY (health_facility_id) REFERENCES health_facilities (id),
    CONSTRAINT fk_birth_records_registrar FOREIGN KEY (registrar_id) REFERENCES users (id),
    CONSTRAINT fk_birth_records_approver FOREIGN KEY (approved_by) REFERENCES users (id),
    CONSTRAINT chk_birth_records_approval CHECK (
        (status IN ('APPROVED', 'CERTIFICATE_ISSUED', 'ARCHIVED') AND approved_by IS NOT NULL AND approved_at IS NOT NULL)
        OR status NOT IN ('APPROVED', 'CERTIFICATE_ISSUED', 'ARCHIVED')
    ),
    INDEX idx_birth_records_workflow (district_id, status, registration_date),
    INDEX idx_birth_records_birth_date (birth_date),
    INDEX idx_birth_records_parents (mother_citizen_id, father_citizen_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS death_causes (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL,
    category VARCHAR(120) NOT NULL,
    description VARCHAR(255) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_death_causes_code UNIQUE (code),
    CONSTRAINT chk_death_causes_active CHECK (is_active IN (0, 1)),
    INDEX idx_death_causes_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS death_notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    notification_number VARCHAR(40) NOT NULL,
    deceased_citizen_id BIGINT UNSIGNED NULL,
    deceased_first_name VARCHAR(100) NOT NULL,
    deceased_middle_name VARCHAR(100) NULL,
    deceased_last_name VARCHAR(100) NOT NULL,
    sex ENUM('MALE', 'FEMALE', 'INTERSEX', 'NOT_STATED') NOT NULL,
    date_of_birth DATE NULL,
    death_date DATE NOT NULL,
    death_time TIME NULL,
    place_of_death VARCHAR(180) NOT NULL,
    residence VARCHAR(255) NULL,
    district_id SMALLINT UNSIGNED NOT NULL,
    chiefdom_id SMALLINT UNSIGNED NULL,
    town_id INT UNSIGNED NULL,
    health_facility_id INT UNSIGNED NULL,
    death_cause_id SMALLINT UNSIGNED NULL,
    cause_details VARCHAR(500) NULL,
    medically_certified TINYINT(1) NOT NULL DEFAULT 0,
    informant_id BIGINT UNSIGNED NOT NULL,
    status ENUM('DRAFT', 'SUBMITTED', 'CORRECTION_REQUESTED', 'ACCEPTED', 'REJECTED', 'ARCHIVED') NOT NULL DEFAULT 'DRAFT',
    submitted_by BIGINT UNSIGNED NOT NULL,
    submitted_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_death_notifications_number UNIQUE (notification_number),
    CONSTRAINT fk_death_notifications_citizen FOREIGN KEY (deceased_citizen_id) REFERENCES citizens (id),
    CONSTRAINT fk_death_notifications_district FOREIGN KEY (district_id) REFERENCES districts (id),
    CONSTRAINT fk_death_notifications_chiefdom FOREIGN KEY (chiefdom_id) REFERENCES chiefdoms (id),
    CONSTRAINT fk_death_notifications_town FOREIGN KEY (town_id) REFERENCES towns (id),
    CONSTRAINT fk_death_notifications_facility FOREIGN KEY (health_facility_id) REFERENCES health_facilities (id),
    CONSTRAINT fk_death_notifications_cause FOREIGN KEY (death_cause_id) REFERENCES death_causes (id),
    CONSTRAINT fk_death_notifications_informant FOREIGN KEY (informant_id) REFERENCES informants (id),
    CONSTRAINT fk_death_notifications_submitter FOREIGN KEY (submitted_by) REFERENCES users (id),
    CONSTRAINT chk_death_notifications_dates CHECK (date_of_birth IS NULL OR death_date >= date_of_birth),
    CONSTRAINT chk_death_notifications_medical CHECK (medically_certified IN (0, 1)),
    INDEX idx_death_notifications_workflow (district_id, status, death_date),
    INDEX idx_death_notifications_facility (health_facility_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS death_records (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    registration_number VARCHAR(40) NOT NULL,
    death_notification_id BIGINT UNSIGNED NULL,
    deceased_citizen_id BIGINT UNSIGNED NOT NULL,
    informant_id BIGINT UNSIGNED NOT NULL,
    district_id SMALLINT UNSIGNED NOT NULL,
    chiefdom_id SMALLINT UNSIGNED NULL,
    town_id INT UNSIGNED NULL,
    health_facility_id INT UNSIGNED NULL,
    death_cause_id SMALLINT UNSIGNED NULL,
    death_date DATE NOT NULL,
    death_time TIME NULL,
    place_of_death VARCHAR(180) NOT NULL,
    residence VARCHAR(255) NULL,
    cause_details VARCHAR(500) NULL,
    medical_certificate_reference VARCHAR(100) NULL,
    registration_date DATE NOT NULL,
    status ENUM('DRAFT', 'SUBMITTED', 'UNDER_REVIEW', 'APPROVED', 'REJECTED', 'CORRECTION_REQUESTED', 'CERTIFICATE_ISSUED', 'ARCHIVED') NOT NULL DEFAULT 'DRAFT',
    registrar_id BIGINT UNSIGNED NOT NULL,
    approved_by BIGINT UNSIGNED NULL,
    approved_at DATETIME NULL,
    rejection_reason VARCHAR(500) NULL,
    version_number INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_death_records_number UNIQUE (registration_number),
    CONSTRAINT uq_death_records_notification UNIQUE (death_notification_id),
    CONSTRAINT uq_death_records_citizen UNIQUE (deceased_citizen_id),
    CONSTRAINT fk_death_records_notification FOREIGN KEY (death_notification_id) REFERENCES death_notifications (id),
    CONSTRAINT fk_death_records_citizen FOREIGN KEY (deceased_citizen_id) REFERENCES citizens (id),
    CONSTRAINT fk_death_records_informant FOREIGN KEY (informant_id) REFERENCES informants (id),
    CONSTRAINT fk_death_records_district FOREIGN KEY (district_id) REFERENCES districts (id),
    CONSTRAINT fk_death_records_chiefdom FOREIGN KEY (chiefdom_id) REFERENCES chiefdoms (id),
    CONSTRAINT fk_death_records_town FOREIGN KEY (town_id) REFERENCES towns (id),
    CONSTRAINT fk_death_records_facility FOREIGN KEY (health_facility_id) REFERENCES health_facilities (id),
    CONSTRAINT fk_death_records_cause FOREIGN KEY (death_cause_id) REFERENCES death_causes (id),
    CONSTRAINT fk_death_records_registrar FOREIGN KEY (registrar_id) REFERENCES users (id),
    CONSTRAINT fk_death_records_approver FOREIGN KEY (approved_by) REFERENCES users (id),
    CONSTRAINT chk_death_records_approval CHECK (
        (status IN ('APPROVED', 'CERTIFICATE_ISSUED', 'ARCHIVED') AND approved_by IS NOT NULL AND approved_at IS NOT NULL)
        OR status NOT IN ('APPROVED', 'CERTIFICATE_ISSUED', 'ARCHIVED')
    ),
    INDEX idx_death_records_workflow (district_id, status, registration_date),
    INDEX idx_death_records_death_date (death_date),
    INDEX idx_death_records_cause (death_cause_id, death_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS supporting_documents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    birth_notification_id BIGINT UNSIGNED NULL,
    birth_record_id BIGINT UNSIGNED NULL,
    death_notification_id BIGINT UNSIGNED NULL,
    death_record_id BIGINT UNSIGNED NULL,
    document_type VARCHAR(80) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    storage_path VARCHAR(500) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    size_bytes INT UNSIGNED NOT NULL,
    sha256 CHAR(64) NOT NULL,
    uploaded_by BIGINT UNSIGNED NOT NULL,
    status ENUM('ACTIVE', 'SUPERSEDED', 'QUARANTINED', 'REMOVED') NOT NULL DEFAULT 'ACTIVE',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_supporting_documents_stored_name UNIQUE (stored_name),
    CONSTRAINT fk_documents_birth_notification FOREIGN KEY (birth_notification_id) REFERENCES birth_notifications (id),
    CONSTRAINT fk_documents_birth_record FOREIGN KEY (birth_record_id) REFERENCES birth_records (id),
    CONSTRAINT fk_documents_death_notification FOREIGN KEY (death_notification_id) REFERENCES death_notifications (id),
    CONSTRAINT fk_documents_death_record FOREIGN KEY (death_record_id) REFERENCES death_records (id),
    CONSTRAINT fk_documents_uploader FOREIGN KEY (uploaded_by) REFERENCES users (id),
    CONSTRAINT chk_documents_single_owner CHECK (
        (birth_notification_id IS NOT NULL) +
        (birth_record_id IS NOT NULL) +
        (death_notification_id IS NOT NULL) +
        (death_record_id IS NOT NULL) = 1
    ),
    CONSTRAINT chk_documents_size CHECK (size_bytes > 0),
    INDEX idx_documents_birth_record (birth_record_id, status),
    INDEX idx_documents_death_record (death_record_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS approval_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    birth_record_id BIGINT UNSIGNED NULL,
    death_record_id BIGINT UNSIGNED NULL,
    action ENUM('SUBMITTED', 'REVIEW_STARTED', 'APPROVED', 'REJECTED', 'CORRECTION_REQUESTED', 'RESUBMITTED', 'ARCHIVED') NOT NULL,
    from_status VARCHAR(40) NULL,
    to_status VARCHAR(40) NOT NULL,
    comments VARCHAR(1000) NULL,
    acted_by BIGINT UNSIGNED NOT NULL,
    acted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_approval_birth_record FOREIGN KEY (birth_record_id) REFERENCES birth_records (id),
    CONSTRAINT fk_approval_death_record FOREIGN KEY (death_record_id) REFERENCES death_records (id),
    CONSTRAINT fk_approval_actor FOREIGN KEY (acted_by) REFERENCES users (id),
    CONSTRAINT chk_approval_single_record CHECK (
        (birth_record_id IS NOT NULL) + (death_record_id IS NOT NULL) = 1
    ),
    INDEX idx_approval_birth (birth_record_id, acted_at),
    INDEX idx_approval_death (death_record_id, acted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS registration_corrections (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    birth_record_id BIGINT UNSIGNED NULL,
    death_record_id BIGINT UNSIGNED NULL,
    requested_by BIGINT UNSIGNED NOT NULL,
    reason VARCHAR(1000) NOT NULL,
    requested_changes LONGTEXT NOT NULL,
    status ENUM('REQUESTED', 'UNDER_REVIEW', 'APPROVED', 'REJECTED', 'APPLIED', 'CANCELLED') NOT NULL DEFAULT 'REQUESTED',
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    review_notes VARCHAR(1000) NULL,
    applied_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_corrections_birth_record FOREIGN KEY (birth_record_id) REFERENCES birth_records (id),
    CONSTRAINT fk_corrections_death_record FOREIGN KEY (death_record_id) REFERENCES death_records (id),
    CONSTRAINT fk_corrections_requester FOREIGN KEY (requested_by) REFERENCES users (id),
    CONSTRAINT fk_corrections_reviewer FOREIGN KEY (reviewed_by) REFERENCES users (id),
    CONSTRAINT chk_corrections_single_record CHECK (
        (birth_record_id IS NOT NULL) + (death_record_id IS NOT NULL) = 1
    ),
    INDEX idx_corrections_birth (birth_record_id, status),
    INDEX idx_corrections_death (death_record_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS certificates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    certificate_number VARCHAR(50) NOT NULL,
    certificate_type ENUM('BIRTH', 'DEATH') NOT NULL,
    birth_record_id BIGINT UNSIGNED NULL,
    death_record_id BIGINT UNSIGNED NULL,
    verification_token_hash CHAR(64) NOT NULL,
    issue_date DATE NOT NULL,
    issued_by BIGINT UNSIGNED NOT NULL,
    status ENUM('ACTIVE', 'REVOKED', 'EXPIRED', 'SUPERSEDED') NOT NULL DEFAULT 'ACTIVE',
    revoked_by BIGINT UNSIGNED NULL,
    revoked_at DATETIME NULL,
    revocation_reason VARCHAR(500) NULL,
    parent_certificate_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_certificates_number UNIQUE (certificate_number),
    CONSTRAINT uq_certificates_token_hash UNIQUE (verification_token_hash),
    CONSTRAINT fk_certificates_birth_record FOREIGN KEY (birth_record_id) REFERENCES birth_records (id),
    CONSTRAINT fk_certificates_death_record FOREIGN KEY (death_record_id) REFERENCES death_records (id),
    CONSTRAINT fk_certificates_issuer FOREIGN KEY (issued_by) REFERENCES users (id),
    CONSTRAINT fk_certificates_revoker FOREIGN KEY (revoked_by) REFERENCES users (id),
    CONSTRAINT fk_certificates_parent FOREIGN KEY (parent_certificate_id) REFERENCES certificates (id),
    CONSTRAINT chk_certificates_record_type CHECK (
        (certificate_type = 'BIRTH' AND birth_record_id IS NOT NULL AND death_record_id IS NULL)
        OR (certificate_type = 'DEATH' AND death_record_id IS NOT NULL AND birth_record_id IS NULL)
    ),
    CONSTRAINT chk_certificates_revocation CHECK (
        (status = 'REVOKED' AND revoked_by IS NOT NULL AND revoked_at IS NOT NULL AND revocation_reason IS NOT NULL)
        OR status <> 'REVOKED'
    ),
    INDEX idx_certificates_birth (birth_record_id, status),
    INDEX idx_certificates_death (death_record_id, status),
    INDEX idx_certificates_issue_date (issue_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS certificate_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_number VARCHAR(50) NOT NULL,
    certificate_type ENUM('BIRTH', 'DEATH') NOT NULL,
    subject_name VARCHAR(200) NULL,
    registration_reference VARCHAR(40) NULL,
    birth_record_id BIGINT UNSIGNED NULL,
    death_record_id BIGINT UNSIGNED NULL,
    requester_user_id BIGINT UNSIGNED NULL,
    requester_name VARCHAR(200) NOT NULL,
    requester_email VARCHAR(254) NULL,
    requester_phone VARCHAR(30) NULL,
    relationship_to_subject VARCHAR(100) NOT NULL,
    purpose VARCHAR(500) NOT NULL,
    tracking_token_hash CHAR(64) NOT NULL,
    status ENUM('SUBMITTED', 'UNDER_REVIEW', 'APPROVED', 'REJECTED', 'READY', 'COLLECTED', 'CANCELLED') NOT NULL DEFAULT 'SUBMITTED',
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    decision_notes VARCHAR(1000) NULL,
    certificate_id BIGINT UNSIGNED NULL,
    fulfilled_at DATETIME NULL,
    collected_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_certificate_requests_number UNIQUE (request_number),
    CONSTRAINT uq_certificate_requests_tracking UNIQUE (tracking_token_hash),
    CONSTRAINT fk_certificate_requests_birth FOREIGN KEY (birth_record_id) REFERENCES birth_records (id),
    CONSTRAINT fk_certificate_requests_death FOREIGN KEY (death_record_id) REFERENCES death_records (id),
    CONSTRAINT fk_certificate_requests_user FOREIGN KEY (requester_user_id) REFERENCES users (id),
    CONSTRAINT fk_certificate_requests_reviewer FOREIGN KEY (reviewed_by) REFERENCES users (id),
    CONSTRAINT fk_certificate_requests_certificate FOREIGN KEY (certificate_id) REFERENCES certificates (id),
    CONSTRAINT chk_certificate_requests_record CHECK (
        (certificate_type = 'BIRTH' AND death_record_id IS NULL)
        OR (certificate_type = 'DEATH' AND birth_record_id IS NULL)
    ),
    INDEX idx_certificate_requests_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS certificate_verifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    certificate_id BIGINT UNSIGNED NULL,
    government_agency_id INT UNSIGNED NULL,
    requested_by_user_id BIGINT UNSIGNED NULL,
    verification_channel ENUM('PUBLIC_WEB', 'AGENCY_PORTAL', 'API') NOT NULL,
    request_reference VARCHAR(100) NULL,
    purpose VARCHAR(255) NULL,
    outcome ENUM('VALID', 'INVALID', 'REVOKED', 'NOT_FOUND', 'RATE_LIMITED', 'FORBIDDEN') NOT NULL,
    requester_ip_hash CHAR(64) NULL,
    user_agent_hash CHAR(64) NULL,
    verified_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_verifications_certificate FOREIGN KEY (certificate_id) REFERENCES certificates (id),
    CONSTRAINT fk_verifications_agency FOREIGN KEY (government_agency_id) REFERENCES government_agencies (id),
    CONSTRAINT fk_verifications_user FOREIGN KEY (requested_by_user_id) REFERENCES users (id),
    INDEX idx_verifications_certificate (certificate_id, verified_at),
    INDEX idx_verifications_agency (government_agency_id, verified_at),
    INDEX idx_verifications_channel_outcome (verification_channel, outcome, verified_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS api_scopes (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_api_scopes_name UNIQUE (name),
    CONSTRAINT chk_api_scopes_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS api_clients (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    government_agency_id INT UNSIGNED NOT NULL,
    client_identifier VARCHAR(80) NOT NULL,
    name VARCHAR(160) NOT NULL,
    status ENUM('ACTIVE', 'SUSPENDED', 'REVOKED') NOT NULL DEFAULT 'ACTIVE',
    rate_limit_per_minute SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    created_by BIGINT UNSIGNED NOT NULL,
    last_used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_api_clients_identifier UNIQUE (client_identifier),
    CONSTRAINT fk_api_clients_agency FOREIGN KEY (government_agency_id) REFERENCES government_agencies (id),
    CONSTRAINT fk_api_clients_creator FOREIGN KEY (created_by) REFERENCES users (id),
    CONSTRAINT chk_api_clients_rate_limit CHECK (rate_limit_per_minute BETWEEN 1 AND 1000),
    INDEX idx_api_clients_agency_status (government_agency_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS api_client_scopes (
    api_client_id BIGINT UNSIGNED NOT NULL,
    api_scope_id SMALLINT UNSIGNED NOT NULL,
    granted_by BIGINT UNSIGNED NOT NULL,
    granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (api_client_id, api_scope_id),
    CONSTRAINT fk_client_scopes_client FOREIGN KEY (api_client_id) REFERENCES api_clients (id) ON DELETE CASCADE,
    CONSTRAINT fk_client_scopes_scope FOREIGN KEY (api_scope_id) REFERENCES api_scopes (id),
    CONSTRAINT fk_client_scopes_granter FOREIGN KEY (granted_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS api_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    api_client_id BIGINT UNSIGNED NOT NULL,
    token_prefix CHAR(12) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    status ENUM('ACTIVE', 'REVOKED', 'EXPIRED') NOT NULL DEFAULT 'ACTIVE',
    expires_at DATETIME NOT NULL,
    last_used_at DATETIME NULL,
    revoked_at DATETIME NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_api_tokens_hash UNIQUE (token_hash),
    CONSTRAINT fk_api_tokens_client FOREIGN KEY (api_client_id) REFERENCES api_clients (id) ON DELETE CASCADE,
    CONSTRAINT fk_api_tokens_creator FOREIGN KEY (created_by) REFERENCES users (id),
    INDEX idx_api_tokens_lookup (token_prefix, status, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS api_access_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    api_client_id BIGINT UNSIGNED NULL,
    api_token_id BIGINT UNSIGNED NULL,
    request_id CHAR(36) NOT NULL,
    http_method VARCHAR(10) NOT NULL,
    endpoint VARCHAR(255) NOT NULL,
    request_ip_hash CHAR(64) NULL,
    request_body_hash CHAR(64) NULL,
    response_status SMALLINT UNSIGNED NOT NULL,
    outcome VARCHAR(50) NOT NULL,
    duration_ms INT UNSIGNED NULL,
    requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_api_access_logs_request UNIQUE (request_id),
    CONSTRAINT fk_api_logs_client FOREIGN KEY (api_client_id) REFERENCES api_clients (id),
    CONSTRAINT fk_api_logs_token FOREIGN KEY (api_token_id) REFERENCES api_tokens (id),
    INDEX idx_api_logs_client_time (api_client_id, requested_at),
    INDEX idx_api_logs_endpoint_status (endpoint, response_status, requested_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    attempted_identifier_hash CHAR(64) NOT NULL,
    ip_address_hash CHAR(64) NOT NULL,
    user_agent_hash CHAR(64) NULL,
    was_successful TINYINT(1) NOT NULL,
    failure_reason VARCHAR(80) NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_login_attempts_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT chk_login_attempts_success CHECK (was_successful IN (0, 1)),
    INDEX idx_login_attempts_identifier (attempted_identifier_hash, attempted_at),
    INDEX idx_login_attempts_ip (ip_address_hash, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    requested_ip_hash CHAR(64) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_password_reset_tokens_hash UNIQUE (token_hash),
    CONSTRAINT fk_password_reset_tokens_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    INDEX idx_password_reset_user_expiry (user_id, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_mfa_recovery_codes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    code_hash CHAR(64) NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mfa_recovery_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    INDEX idx_mfa_recovery_lookup (user_id, used_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    notification_type VARCHAR(80) NOT NULL,
    title VARCHAR(180) NOT NULL,
    message VARCHAR(1000) NOT NULL,
    action_url VARCHAR(500) NULL,
    read_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    INDEX idx_notifications_user_unread (user_id, read_at, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS system_settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(120) NOT NULL,
    setting_value LONGTEXT NOT NULL,
    value_type ENUM('STRING', 'INTEGER', 'BOOLEAN', 'JSON') NOT NULL DEFAULT 'STRING',
    is_public TINYINT(1) NOT NULL DEFAULT 0,
    updated_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_system_settings_key UNIQUE (setting_key),
    CONSTRAINT fk_system_settings_user FOREIGN KEY (updated_by) REFERENCES users (id),
    CONSTRAINT chk_system_settings_public CHECK (is_public IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    event_type VARCHAR(100) NOT NULL,
    entity_type VARCHAR(80) NULL,
    entity_identifier VARCHAR(100) NULL,
    action VARCHAR(80) NOT NULL,
    outcome ENUM('SUCCESS', 'FAILURE', 'DENIED') NOT NULL,
    summary VARCHAR(500) NOT NULL,
    before_data LONGTEXT NULL,
    after_data LONGTEXT NULL,
    request_id CHAR(36) NULL,
    ip_address_hash CHAR(64) NULL,
    user_agent_hash CHAR(64) NULL,
    occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_logs_user FOREIGN KEY (user_id) REFERENCES users (id),
    INDEX idx_audit_logs_user_time (user_id, occurred_at),
    INDEX idx_audit_logs_entity (entity_type, entity_identifier, occurred_at),
    INDEX idx_audit_logs_event_time (event_type, occurred_at),
    INDEX idx_audit_logs_request (request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
