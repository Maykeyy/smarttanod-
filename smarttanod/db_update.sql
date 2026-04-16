-- SmartTanod - Database Schema Update
-- Run this migration to add all new tables and columns

-- ============================================================
-- Barangays table
-- ============================================================
CREATE TABLE IF NOT EXISTS barangays (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    boundary_geojson LONGTEXT DEFAULT NULL,
    logo_path VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Ensure columns exist (safe to run multiple times)
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'barangays' AND COLUMN_NAME = 'boundary_geojson');
SET @query = IF(@col_exists = 0, 'ALTER TABLE barangays ADD COLUMN boundary_geojson LONGTEXT DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'barangays' AND COLUMN_NAME = 'logo_path');
SET @query = IF(@col_exists = 0, 'ALTER TABLE barangays ADD COLUMN logo_path VARCHAR(255) DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'barangays' AND COLUMN_NAME = 'report_template_path');
SET @query = IF(@col_exists = 0, 'ALTER TABLE barangays ADD COLUMN report_template_path VARCHAR(255) DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Users table - ensure barangay_id column
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'barangay_id');
SET @query = IF(@col_exists = 0, 'ALTER TABLE users ADD COLUMN barangay_id INT DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Zones table - ensure new columns
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'zones' AND COLUMN_NAME = 'barangay_id');
SET @query = IF(@col_exists = 0, 'ALTER TABLE zones ADD COLUMN barangay_id INT DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'zones' AND COLUMN_NAME = 'geojson');
SET @query = IF(@col_exists = 0, 'ALTER TABLE zones ADD COLUMN geojson TEXT DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'zones' AND COLUMN_NAME = 'risk_level');
SET @query = IF(@col_exists = 0, 'ALTER TABLE zones ADD COLUMN risk_level VARCHAR(20) DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'zones' AND COLUMN_NAME = 'risk_override');
SET @query = IF(@col_exists = 0, 'ALTER TABLE zones ADD COLUMN risk_override VARCHAR(20) DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'zones' AND COLUMN_NAME = 'incident_score');
SET @query = IF(@col_exists = 0, 'ALTER TABLE zones ADD COLUMN incident_score INT DEFAULT 0', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Password reset tokens
-- ============================================================
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token (token),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Scheduler snapshots
-- ============================================================
CREATE TABLE IF NOT EXISTS scheduler_snapshots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    month INT NOT NULL,
    year INT NOT NULL,
    snapshot_data LONGTEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_month_year (month, year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Incidents - ensure resolved_at column
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'resolved_at');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN resolved_at DATETIME DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Evidence table (ensure exists)
-- ============================================================
CREATE TABLE IF NOT EXISTS evidence (
    id INT AUTO_INCREMENT PRIMARY KEY,
    incident_id INT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_type VARCHAR(20) NOT NULL,
    uploaded_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- (admin@gmail.com removed — only superadmin@gmail.com is the system account)

-- ============================================================
-- ML Feature columns on incidents
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'weather_condition');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN weather_condition VARCHAR(50) DEFAULT ''clear''', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'day_of_week');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN day_of_week TINYINT DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Patrol Outcomes - feedback loop for ML retraining
-- ============================================================
CREATE TABLE IF NOT EXISTS patrol_outcomes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patrol_id INT NOT NULL,
    outcome ENUM('incident','near_miss','clear') NOT NULL DEFAULT 'clear',
    notes TEXT DEFAULT NULL,
    reported_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_patrol (patrol_id),
    INDEX idx_outcome (outcome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- ML Risk Scores - cached predictions from ML service
-- ============================================================
CREATE TABLE IF NOT EXISTS ml_risk_scores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    zone_id INT NOT NULL,
    date DATE NOT NULL,
    time_slot VARCHAR(20) NOT NULL,
    risk_score DECIMAL(5,4) NOT NULL,
    confidence DECIMAL(5,4) DEFAULT NULL,
    predicted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_zone_date_slot (zone_id, date, time_slot),
    INDEX idx_date (date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- ML Model Metadata - track model versions and accuracy
-- ============================================================
CREATE TABLE IF NOT EXISTS ml_model_metadata (
    id INT AUTO_INCREMENT PRIMARY KEY,
    model_name VARCHAR(100) NOT NULL,
    version INT NOT NULL DEFAULT 1,
    accuracy DECIMAL(5,4) DEFAULT NULL,
    trained_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    training_samples INT DEFAULT 0,
    file_path VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Patrols - ensure status and barangay_id columns exist
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patrols' AND COLUMN_NAME = 'status');
SET @query = IF(@col_exists = 0, 'ALTER TABLE patrols ADD COLUMN status VARCHAR(20) DEFAULT ''Scheduled''', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patrols' AND COLUMN_NAME = 'barangay_id');
SET @query = IF(@col_exists = 0, 'ALTER TABLE patrols ADD COLUMN barangay_id INT DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Tanods - ensure barangay_id column exists
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tanods' AND COLUMN_NAME = 'barangay_id');
SET @query = IF(@col_exists = 0, 'ALTER TABLE tanods ADD COLUMN barangay_id INT DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Incidents - ensure deletion_requested column exists
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'deletion_requested');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN deletion_requested TINYINT(1) DEFAULT 0', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Incidents - ensure incident_date column exists
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'incident_date');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN incident_date DATE DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Incidents - ensure incident_time column exists
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'incident_time');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN incident_time TIME DEFAULT NULL AFTER incident_date', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Evidence - ensure deletion_requested column exists
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'evidence' AND COLUMN_NAME = 'deletion_requested');
SET @query = IF(@col_exists = 0, 'ALTER TABLE evidence ADD COLUMN deletion_requested TINYINT(1) DEFAULT 0', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Tanods - ensure mobile_number column exists
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tanods' AND COLUMN_NAME = 'mobile_number');
SET @query = IF(@col_exists = 0, 'ALTER TABLE tanods ADD COLUMN mobile_number VARCHAR(20) DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Patrols - ensure finalized column exists (locks past schedules)
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patrols' AND COLUMN_NAME = 'finalized');
SET @query = IF(@col_exists = 0, 'ALTER TABLE patrols ADD COLUMN finalized TINYINT(1) DEFAULT 0', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- SMS Notifications - log all sent/pending SMS messages
-- ============================================================
CREATE TABLE IF NOT EXISTS sms_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tanod_id INT NOT NULL,
    patrol_id INT NOT NULL,
    mobile_number VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    notification_type ENUM('reminder','on_time') NOT NULL,
    status ENUM('pending','sent','failed') DEFAULT 'pending',
    scheduled_at DATETIME DEFAULT NULL,
    sent_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_patrol (patrol_id),
    INDEX idx_tanod (tanod_id),
    INDEX idx_status_scheduled (status, scheduled_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Role System Overhaul: admin → super_admin, add barangay_admin
-- ============================================================
-- First, alter the ENUM to include new role values
ALTER TABLE users MODIFY COLUMN role ENUM('super_admin','barangay_admin','clerk') NOT NULL DEFAULT 'clerk';
-- Then rename existing admin users
UPDATE users SET role = 'super_admin' WHERE role = 'admin' OR (id = 1 AND (role = '' OR role IS NULL));

-- ============================================================
-- Patrol Outcomes - add description, approval workflow columns
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patrol_outcomes' AND COLUMN_NAME = 'description');
SET @query = IF(@col_exists = 0, 'ALTER TABLE patrol_outcomes ADD COLUMN description TEXT DEFAULT NULL AFTER outcome', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patrol_outcomes' AND COLUMN_NAME = 'approval_status');
SET @query = IF(@col_exists = 0, 'ALTER TABLE patrol_outcomes ADD COLUMN approval_status VARCHAR(20) DEFAULT ''approved''', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patrol_outcomes' AND COLUMN_NAME = 'approved_by');
SET @query = IF(@col_exists = 0, 'ALTER TABLE patrol_outcomes ADD COLUMN approved_by INT DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patrol_outcomes' AND COLUMN_NAME = 'approved_at');
SET @query = IF(@col_exists = 0, 'ALTER TABLE patrol_outcomes ADD COLUMN approved_at DATETIME DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Approval Requests - generic approval workflow table
-- ============================================================
CREATE TABLE IF NOT EXISTS approval_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    entity_type VARCHAR(50) NOT NULL DEFAULT 'patrol_outcome',
    entity_id INT DEFAULT NULL,
    action VARCHAR(20) NOT NULL DEFAULT 'create',
    requested_by INT NOT NULL,
    request_data JSON DEFAULT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    reviewed_by INT DEFAULT NULL,
    reviewed_at DATETIME DEFAULT NULL,
    barangay_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_barangay (barangay_id),
    INDEX idx_requested_by (requested_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Users - add status column for registration approval workflow
-- (MUST run before the Super Admin insert below)
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'status');
SET @query = IF(@col_exists = 0, 'ALTER TABLE users ADD COLUMN status ENUM(''pending'',''active'',''rejected'') NOT NULL DEFAULT ''active''', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Ensure existing users are active (so they are not locked out)
UPDATE users SET status = 'active' WHERE status IS NULL OR status = '';

-- Ensure super_admin accounts are always active
UPDATE users SET status = 'active' WHERE role = 'super_admin';

-- ============================================================
-- Super Admin default account
-- Password: 123123 (bcrypt hashed)
-- ============================================================
INSERT INTO users (name, email, password, role, status)
VALUES ('Super Admin', 'superadmin@gmail.com', '$2y$10$56WAjAfZ8Ez2axRcPqdJX.IroityEILtqnji3Zmo9AEYV3dg0hx5W', 'super_admin', 'active')
ON DUPLICATE KEY UPDATE role = 'super_admin', status = 'active';

-- ============================================================
-- Tanods - add address column
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tanods' AND COLUMN_NAME = 'address');
SET @query = IF(@col_exists = 0, 'ALTER TABLE tanods ADD COLUMN address VARCHAR(255) DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Remove ML and SMS features (tables no longer used)
-- ============================================================
DROP TABLE IF EXISTS ml_risk_scores;
DROP TABLE IF EXISTS ml_model_metadata;
DROP TABLE IF EXISTS sms_notifications;

-- ============================================================
-- Incidents - ensure incident_id VARCHAR column exists
-- (replaces old incident_code column if present)
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'incident_id');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN incident_id VARCHAR(50) DEFAULT NULL AFTER id', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill incident_id from incident_code if incident_code exists
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'incident_code');
SET @query = IF(@col_exists > 0, 'UPDATE incidents SET incident_id = incident_code WHERE incident_id IS NULL AND incident_code IS NOT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Drop incident_code column if it exists
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'incident_code');
SET @query = IF(@col_exists > 0, 'ALTER TABLE incidents DROP COLUMN incident_code', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Zones - algorithm output columns (weighted scoring + SMA)
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'zones' AND COLUMN_NAME = 'weighted_score');
SET @query = IF(@col_exists = 0, 'ALTER TABLE zones ADD COLUMN weighted_score DECIMAL(8,2) DEFAULT 0', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'zones' AND COLUMN_NAME = 'risk_trend');
SET @query = IF(@col_exists = 0, 'ALTER TABLE zones ADD COLUMN risk_trend VARCHAR(20) DEFAULT ''stable''', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Users - must_change_password flag (forgot password approval flow)
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'must_change_password');
SET @query = IF(@col_exists = 0, 'ALTER TABLE users ADD COLUMN must_change_password TINYINT(1) DEFAULT 0', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Evidence - thumbnail_path for optimized gallery loading
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'evidence' AND COLUMN_NAME = 'thumbnail_path');
SET @query = IF(@col_exists = 0, 'ALTER TABLE evidence ADD COLUMN thumbnail_path VARCHAR(255) DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Incidents - add title column for better identification
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'title');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN title VARCHAR(255) DEFAULT NULL AFTER incident_id', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Incidents - report_type column (blotter vs incident)
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'report_type');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN report_type VARCHAR(20) NOT NULL DEFAULT ''incident'' AFTER title', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Incidents - blotter-specific fields
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'complainant_name');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN complainant_name VARCHAR(255) DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'respondent_name');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN respondent_name VARCHAR(255) DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'settlement_details');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN settlement_details TEXT DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Incidents - conversion_history (tracks blotter<->incident conversions)
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'conversion_history');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN conversion_history JSON DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Drop scheduler_snapshots table (undo feature removed, reset handles rollback)
-- ============================================================
DROP TABLE IF EXISTS scheduler_snapshots;

-- ============================================================
-- Patrols - add risk_level column to freeze priority at creation time
-- This ensures patrol colors/priority stay consistent regardless of
-- subsequent zone re-analysis by any user role.
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patrols' AND COLUMN_NAME = 'risk_level');
SET @query = IF(@col_exists = 0, 'ALTER TABLE patrols ADD COLUMN risk_level VARCHAR(20) DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill existing patrols with their zone's current risk_level
UPDATE patrols p
JOIN zones z ON p.zone_id = z.id
SET p.risk_level = COALESCE(z.risk_override, z.risk_level)
WHERE p.risk_level IS NULL;

-- ============================================================
-- Incidents - blotter-specific extra fields
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'blotter_type');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN blotter_type VARCHAR(50) DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'complainant_address');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN complainant_address VARCHAR(255) DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'respondent_address');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN respondent_address VARCHAR(255) DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Incidents - incident-specific extra fields
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'responding_unit');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN responding_unit VARCHAR(255) DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incidents' AND COLUMN_NAME = 'num_victims');
SET @query = IF(@col_exists = 0, 'ALTER TABLE incidents ADD COLUMN num_victims INT DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Barangays - captain_name for Letter of Endorsement
-- ============================================================
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'barangays' AND COLUMN_NAME = 'captain_name');
SET @query = IF(@col_exists = 0, 'ALTER TABLE barangays ADD COLUMN captain_name VARCHAR(255) DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Remove admin@gmail.com system account (only superadmin@gmail.com allowed)
-- ============================================================
DELETE FROM users WHERE email = 'admin@gmail.com' AND role = 'super_admin';

-- ============================================================
-- Deduplicate roles: keep only 1 Barangay Admin + 1 Clerk per barangay
-- For each barangay+role combo, keep the oldest account (MIN id) and delete the rest.
-- ============================================================
DELETE u FROM users u
INNER JOIN (
    SELECT barangay_id, role, MIN(id) as keep_id
    FROM users
    WHERE role IN ('barangay_admin', 'clerk') AND barangay_id IS NOT NULL
    GROUP BY barangay_id, role
    HAVING COUNT(*) > 1
) dup ON u.barangay_id = dup.barangay_id AND u.role = dup.role AND u.id != dup.keep_id;

-- ============================================================
-- Priority Enum Fix: Rename 'Medium' → 'Moderate'
-- ============================================================
ALTER TABLE incidents MODIFY COLUMN priority ENUM('Low','Moderate','High','Urgent') DEFAULT 'Low';
UPDATE incidents SET priority = 'Moderate' WHERE priority = 'Medium' OR priority = '' OR priority IS NULL;

