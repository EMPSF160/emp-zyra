-- ============================================================
-- CT Employee Portal — Complete Schema v5
-- Database: employee_portal
-- ============================================================

CREATE DATABASE IF NOT EXISTS `employee_portal`
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `employee_portal`;

-- ============================================================
-- USERS (MD, HR, EMPLOYEE)
-- ============================================================
CREATE TABLE  NOT EXISTS `users` (
    `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role`           ENUM('MD','HR','EMPLOYEE') NOT NULL,
    `username`       VARCHAR(100) NOT NULL UNIQUE,
    `password_plain` VARCHAR(255) NOT NULL,          -- plain text password
    `full_name`      VARCHAR(200) NOT NULL DEFAULT '',
    `employee_id`    VARCHAR(20)  NULL DEFAULT NULL,   -- only for EMPLOYEE role
    `created_by`     INT UNSIGNED NULL DEFAULT NULL,   -- FK → users.id
    `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_users_employee_id` (`employee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed MD account (username: maari  password: maari01)
INSERT IGNORE INTO `users` (`role`, `username`, `password_plain`, `full_name`)
VALUES ('MD', 'maari', 'maari01', 'MD Admin');

-- ============================================================
-- EMPLOYEES
-- ============================================================
CREATE TABLE IF NOT EXISTS `employees` (
    `id`                        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `employee_id`               VARCHAR(20)  NOT NULL UNIQUE,
    `full_name`                 VARCHAR(200) NOT NULL,
    `dob`                       DATE         NULL,
    `gender`                    ENUM('Male','Female','Other') NULL,
    `marital_status`            ENUM('Single','Married','Divorced','Widowed') NULL,
    `email`                     VARCHAR(200) NULL,
    `phone`                     VARCHAR(20)  NULL,
    `alternate_phone`           VARCHAR(20)  NULL,
    `permanent_address`         TEXT         NULL,
    `communication_address`     TEXT         NULL,
    `current_address`           TEXT         NULL, -- Legacy compatibility
    `personal_notes`            TEXT         NULL,
    
    `designation`               VARCHAR(200) NULL,
    `department`                VARCHAR(200) NULL,
    `date_of_joining`           DATE         NULL,
    `date_of_relieving`         DATE         NULL,
    `resigned_date`             DATE         NULL, -- Legacy compatibility
    `monthly_salary`            DECIMAL(12,2) NULL DEFAULT 0,
    `annual_salary`             DECIMAL(12,2) NULL DEFAULT 0,
    `employment_notes`          TEXT         NULL,

    -- Bank Details (Merged)
    `bank_name`                 VARCHAR(200) NULL,
    `bank_account_number`       VARCHAR(50)  NULL,
    `ifsc_code`                 VARCHAR(20)  NULL,
    
    -- Reference Details
    `ref_name`                  VARCHAR(200) NULL,
    `ref_phone`                 VARCHAR(20)  NULL,
    `ref_amount`                DECIMAL(12,2) NULL DEFAULT 0,
    `paid_amount`               DECIMAL(12,2) NULL DEFAULT 0,
    `balance_amount`            DECIMAL(12,2) NULL DEFAULT 0,

    -- Identity & Education Numbers
    `aadhaar_number`            VARCHAR(20)  NULL,
    `pan_number`                VARCHAR(20)  NULL,
    `tax_pan`                   VARCHAR(20)  NULL, -- Legacy compatibility
    `sslc_number`               VARCHAR(100) NULL,
    `hsc_number`                VARCHAR(100) NULL,
    `ug_number`                 VARCHAR(100) NULL,
    `pg_number`                 VARCHAR(100) NULL,
    
    `personal_doc_notes`        TEXT         NULL,
    `office_doc_notes`          TEXT         NULL,

    `created_by_user_id`        INT UNSIGNED NULL,
    `created_at`                DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`                DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `employment_type`           VARCHAR(20)  NULL DEFAULT NULL, -- Legacy compatibility
    INDEX `idx_emp_created_by`  (`created_by_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- EMPLOYEE DOCUMENTS
-- ============================================================
CREATE TABLE IF NOT EXISTS `employee_documents` (
    `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `employee_id` VARCHAR(20)  NOT NULL,
    `doc_type`    VARCHAR(100) NOT NULL,
    `file_path`   VARCHAR(500) NOT NULL,
    `uploaded_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_docs_employee` (`employee_id`),
    INDEX `idx_docs_type`     (`doc_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- LEGACY TABLES (KEPT FOR COMPATIBILITY WITH OLD SCRIPTS IF ANY)
-- ============================================================
CREATE TABLE IF NOT EXISTS `employee_kyc` (
    `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `employee_id`    VARCHAR(20)  NOT NULL,
    `gov_id_type`    VARCHAR(50)  NULL,
    `gov_id_number`  VARCHAR(100) NULL,
    `pan`            VARCHAR(20)  NULL,
    UNIQUE KEY `uq_employee_kyc` (`employee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `employee_bank_details` (
    `id`                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `employee_id`          VARCHAR(20)  NOT NULL,
    `bank_account_number`  VARCHAR(50)  NULL,
    `ifsc_code`            VARCHAR(20)  NULL,
    `bank_name`            VARCHAR(200) NULL,
    UNIQUE KEY `uq_employee_bank` (`employee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- PAYROLL RUNS & PAYSLIPS
-- ============================================================
CREATE TABLE IF NOT EXISTS `payroll_runs` (
    `id`                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `period_start`        DATE         NOT NULL,
    `period_end`          DATE         NOT NULL,
    `status`              ENUM('DRAFT','FINALIZED') NOT NULL DEFAULT 'DRAFT',
    `created_by_user_id`  INT UNSIGNED  NULL,
    `created_at`          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `payslips` (
    `id`                 INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
    `employee_id`        VARCHAR(20)   NOT NULL,
    `payroll_run_id`     INT UNSIGNED  NOT NULL,
    `gross_amount`       DECIMAL(12,2) NOT NULL DEFAULT 0,
    `deductions_amount`  DECIMAL(12,2) NOT NULL DEFAULT 0,
    `net_amount`         DECIMAL(12,2) NOT NULL DEFAULT 0,
    `status`             ENUM('GENERATED','UPLOADED') NOT NULL DEFAULT 'GENERATED',
    `uploaded_file_path` VARCHAR(500)  NULL,
    `generated_at`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_payslips_employee`    (`employee_id`),
    INDEX `idx_payslips_payroll_run` (`payroll_run_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
