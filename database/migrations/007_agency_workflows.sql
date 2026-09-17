-- Migration 007: Agency-Specific Verification Workflows (Immigration & Police)
-- Adds verification_type column to certificate_verifications and seeds demonstration institutions.

ALTER TABLE certificate_verifications
ADD COLUMN IF NOT EXISTS verification_type VARCHAR(50) NOT NULL DEFAULT 'CERTIFICATE' AFTER verification_channel;

ALTER TABLE certificate_verifications
ADD INDEX IF NOT EXISTS idx_verifications_type (verification_type);

-- Seed demonstration institutions for Immigration and Police if not existing
INSERT IGNORE INTO institutions (code, name, institution_type, district_id, email)
SELECT 'EH-AGENCY-IMM', 'Sierra Leone Immigration Department', 'GOVERNMENT_AGENCY', id, 'immigration@example.test'
FROM districts WHERE code = 'WUR';

INSERT IGNORE INTO institutions (code, name, institution_type, district_id, email)
SELECT 'EH-AGENCY-SLP', 'Sierra Leone Police', 'GOVERNMENT_AGENCY', id, 'police@example.test'
FROM districts WHERE code = 'WUR';

-- Seed demonstration government agencies for Immigration and Police
INSERT IGNORE INTO government_agencies (
    institution_id, contact_name, contact_email, verification_purpose
)
SELECT id, 'Immigration Verification Desk', 'immigration.desk@example.test',
       'Passport eligibility, lineage, and citizenship verification'
FROM institutions WHERE code = 'EH-AGENCY-IMM';

INSERT IGNORE INTO government_agencies (
    institution_id, contact_name, contact_email, verification_purpose
)
SELECT id, 'Police Central Intelligence Desk', 'police.cid@example.test',
       'Criminal investigations, deceased status confirmation, and age verification'
FROM institutions WHERE code = 'EH-AGENCY-SLP';
