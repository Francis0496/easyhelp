-- EasyHelp Phase 2 fictional demonstration and lookup seed data
-- All persons, identifiers, institutions, and contact details are fictional.

USE easyhelp_db;
SET NAMES utf8mb4;

START TRANSACTION;

INSERT IGNORE INTO districts (code, name, province) VALUES
    ('WUR', 'Western Area Urban', 'Western Area'),
    ('WRR', 'Western Area Rural', 'Western Area'),
    ('BO', 'Bo', 'Southern Province'),
    ('BOM', 'Bombali', 'Northern Province'),
    ('KEN', 'Kenema', 'Eastern Province');

INSERT IGNORE INTO chiefdoms (district_id, code, name)
SELECT id, 'WUR-CEN', 'Central Freetown' FROM districts WHERE code = 'WUR';
INSERT IGNORE INTO chiefdoms (district_id, code, name)
SELECT id, 'BO-KAK', 'Kakua' FROM districts WHERE code = 'BO';
INSERT IGNORE INTO chiefdoms (district_id, code, name)
SELECT id, 'KEN-NIK', 'Nongowa' FROM districts WHERE code = 'KEN';

INSERT IGNORE INTO towns (chiefdom_id, name)
SELECT id, 'Freetown Demonstration Centre' FROM chiefdoms WHERE code = 'WUR-CEN';
INSERT IGNORE INTO towns (chiefdom_id, name)
SELECT id, 'Bo Demonstration Town' FROM chiefdoms WHERE code = 'BO-KAK';
INSERT IGNORE INTO towns (chiefdom_id, name)
SELECT id, 'Kenema Demonstration Town' FROM chiefdoms WHERE code = 'KEN-NIK';

INSERT IGNORE INTO institutions (code, name, institution_type, district_id, email) VALUES
    ('EH-NATIONAL', 'EasyHelp National Registry Demo', 'REGISTRY', NULL, 'registry@example.test'),
    ('EH-STATS', 'EasyHelp Statistics Unit Demo', 'STATISTICS', NULL, 'statistics@example.test');

INSERT IGNORE INTO institutions (code, name, institution_type, district_id, email)
SELECT 'EH-HOSP-WUR', 'EasyHelp Central Hospital Demo', 'HEALTH_FACILITY', id, 'hospital@example.test'
FROM districts WHERE code = 'WUR';

INSERT IGNORE INTO institutions (code, name, institution_type, district_id, email)
SELECT 'EH-AGENCY-01', 'EasyHelp Identity Verification Agency Demo', 'GOVERNMENT_AGENCY', id, 'agency@example.test'
FROM districts WHERE code = 'WUR';

INSERT IGNORE INTO health_facilities (
    institution_id, facility_code, facility_type, chiefdom_id, town_id
)
SELECT i.id, 'EHH-WUR-001', 'HOSPITAL', c.id, t.id
FROM institutions i
JOIN chiefdoms c ON c.code = 'WUR-CEN'
JOIN towns t ON t.chiefdom_id = c.id AND t.name = 'Freetown Demonstration Centre'
WHERE i.code = 'EH-HOSP-WUR';

INSERT IGNORE INTO government_agencies (
    institution_id, contact_name, contact_email, verification_purpose
)
SELECT id, 'Sample Agency Contact', 'agency.contact@example.test',
       'Fictional identity and civil-status verification demonstrations'
FROM institutions WHERE code = 'EH-AGENCY-01';

INSERT IGNORE INTO roles (name, display_name, description, is_system) VALUES
    ('super_administrator', 'Super Administrator', 'Manages system access, settings, institutions, and API clients.', 1),
    ('national_registrar', 'National Registrar', 'Reviews and approves national civil registration records.', 1),
    ('district_registrar', 'District Registrar', 'Manages authorized records within assigned districts.', 1),
    ('health_facility_officer', 'Health Facility Officer', 'Submits notifications for assigned health facilities.', 1),
    ('government_agency_officer', 'Government Agency Officer', 'Performs scoped verification for an assigned agency.', 1),
    ('statistics_officer', 'Statistics Officer', 'Views privacy-aware aggregated reports.', 1),
    ('public_user', 'Citizen or Public User', 'Uses permitted public requests and verification services.', 1);

INSERT IGNORE INTO permissions (name, module, description) VALUES
    ('users.create', 'users', 'Create user accounts'),
    ('users.view', 'users', 'View authorized user accounts'),
    ('users.update', 'users', 'Update authorized user accounts'),
    ('users.suspend', 'users', 'Suspend user accounts'),
    ('roles.manage', 'authorization', 'Manage roles'),
    ('permissions.manage', 'authorization', 'Manage permission grants'),
    ('institutions.manage', 'administration', 'Manage institutions'),
    ('locations.manage', 'administration', 'Manage location lookup data'),
    ('births.create', 'births', 'Create birth notifications and records'),
    ('births.view', 'births', 'View authorized birth records'),
    ('births.submit', 'births', 'Submit birth records for review'),
    ('births.review', 'births', 'Review submitted birth records'),
    ('births.approve', 'births', 'Approve or reject birth records'),
    ('births.correct', 'births', 'Request or apply controlled birth corrections'),
    ('deaths.create', 'deaths', 'Create death notifications and records'),
    ('deaths.view', 'deaths', 'View authorized death records'),
    ('deaths.submit', 'deaths', 'Submit death records for review'),
    ('deaths.review', 'deaths', 'Review submitted death records'),
    ('deaths.approve', 'deaths', 'Approve or reject death records'),
    ('deaths.correct', 'deaths', 'Request or apply controlled death corrections'),
    ('citizens.view', 'citizens', 'View authorized citizen profiles'),
    ('citizens.manage', 'citizens', 'Create and update citizen profiles'),
    ('relationships.manage', 'citizens', 'Manage authorized citizen relationships'),
    ('certificates.issue', 'certificates', 'Issue certificates'),
    ('certificates.reissue', 'certificates', 'Reissue certificates'),
    ('certificates.revoke', 'certificates', 'Revoke certificates'),
    ('certificates.verify', 'certificates', 'Verify certificate status'),
    ('requests.create', 'requests', 'Create certificate requests'),
    ('requests.view', 'requests', 'View authorized certificate requests'),
    ('requests.manage', 'requests', 'Review certificate requests'),
    ('agencies.verify', 'agencies', 'Perform permitted agency verification'),
    ('agencies.history', 'agencies', 'View assigned agency verification history'),
    ('api.manage', 'api', 'Manage API clients, scopes, and tokens'),
    ('reports.view', 'reports', 'View authorized reports'),
    ('reports.export', 'reports', 'Export authorized aggregated reports'),
    ('audit.view', 'audit', 'View audit logs'),
    ('settings.manage', 'settings', 'Manage system settings');

INSERT IGNORE INTO api_scopes (name, description) VALUES
    ('birth.exists', 'Confirm whether a matching approved birth record exists'),
    ('birth.age.verify', 'Verify an age or date of birth with minimal disclosure'),
    ('death.status.verify', 'Confirm whether a citizen is recorded as deceased'),
    ('certificate.birth.verify', 'Verify a birth certificate status'),
    ('certificate.death.verify', 'Verify a death certificate status'),
    ('relationship.parent_child.verify', 'Verify an approved parent-child relationship');

-- Conservative default role grants. Application data scope remains constrained
-- separately by district, facility, and government-agency assignments.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'super_administrator';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r
JOIN permissions p ON p.name IN (
    'births.view', 'births.review', 'births.approve', 'births.correct',
    'deaths.view', 'deaths.review', 'deaths.approve', 'deaths.correct',
    'citizens.view', 'citizens.manage', 'relationships.manage',
    'certificates.issue', 'certificates.reissue', 'certificates.revoke', 'certificates.verify',
    'requests.view', 'requests.manage', 'reports.view', 'reports.export'
)
WHERE r.name = 'national_registrar';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r
JOIN permissions p ON p.name IN (
    'births.create', 'births.view', 'births.submit', 'births.review',
    'deaths.create', 'deaths.view', 'deaths.submit', 'deaths.review',
    'citizens.view', 'citizens.manage', 'relationships.manage',
    'certificates.verify', 'requests.view'
)
WHERE r.name = 'district_registrar';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r
JOIN permissions p ON p.name IN (
    'births.create', 'births.view', 'births.submit',
    'deaths.create', 'deaths.view', 'deaths.submit'
)
WHERE r.name = 'health_facility_officer';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r
JOIN permissions p ON p.name IN ('certificates.verify', 'agencies.verify', 'agencies.history')
WHERE r.name = 'government_agency_officer';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r
JOIN permissions p ON p.name IN ('reports.view', 'reports.export')
WHERE r.name = 'statistics_officer';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r
JOIN permissions p ON p.name IN ('certificates.verify', 'requests.create', 'requests.view')
WHERE r.name = 'public_user';
INSERT IGNORE INTO death_causes (code, category, description) VALUES
    ('DEMO-NAT', 'Natural causes', 'Fictional natural-cause category for demonstrations'),
    ('DEMO-MAT', 'Maternal health', 'Fictional maternal-health category for demonstrations'),
    ('DEMO-ACC', 'External causes', 'Fictional accidental-death category for demonstrations'),
    ('DEMO-UNK', 'Undetermined', 'Cause not established in the demonstration record');

INSERT INTO system_settings (setting_key, setting_value, value_type, is_public)
VALUES
    ('system.prototype_notice', 'This is a fictional dissertation prototype and not an official government service.', 'STRING', 1),
    ('system.default_timezone', 'Africa/Freetown', 'STRING', 0),
    ('security.login_max_attempts', '5', 'INTEGER', 0),
    ('security.lockout_minutes', '15', 'INTEGER', 0),
    ('privacy.public_verification_minimal', 'true', 'BOOLEAN', 0)
ON DUPLICATE KEY UPDATE
    setting_value = VALUES(setting_value),
    value_type = VALUES(value_type),
    is_public = VALUES(is_public);

COMMIT;

