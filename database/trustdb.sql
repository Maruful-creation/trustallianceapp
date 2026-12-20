-- TRUST ALLIANCE ERP master database
-- Import with phpMyAdmin or the MySQL command line.
-- Demo login: admin@trustalliance.local / ChangeMe123!
-- Change the demo password immediately after the first login.

CREATE DATABASE IF NOT EXISTS `trustdb`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE `trustdb`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
    `password` VARCHAR(255) NOT NULL,
    `remember_token` VARCHAR(100) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `role` VARCHAR(255) NOT NULL DEFAULT 'Member',
    `status` VARCHAR(255) NOT NULL DEFAULT 'active',
    PRIMARY KEY (`id`),
    UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
    `email` VARCHAR(255) NOT NULL,
    `token` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sessions` (
    `id` VARCHAR(255) NOT NULL,
    `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `user_agent` TEXT NULL,
    `payload` LONGTEXT NOT NULL,
    `last_activity` INT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `sessions_user_id_index` (`user_id`),
    KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache` (
    `key` VARCHAR(255) NOT NULL,
    `value` MEDIUMTEXT NOT NULL,
    `expiration` INT NOT NULL,
    PRIMARY KEY (`key`),
    KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache_locks` (
    `key` VARCHAR(255) NOT NULL,
    `owner` VARCHAR(255) NOT NULL,
    `expiration` INT NOT NULL,
    PRIMARY KEY (`key`),
    KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `queue` VARCHAR(255) NOT NULL,
    `payload` LONGTEXT NOT NULL,
    `attempts` TINYINT UNSIGNED NOT NULL,
    `reserved_at` INT UNSIGNED NULL DEFAULT NULL,
    `available_at` INT UNSIGNED NOT NULL,
    `created_at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_batches` (
    `id` VARCHAR(255) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `total_jobs` INT NOT NULL,
    `pending_jobs` INT NOT NULL,
    `failed_jobs` INT NOT NULL,
    `failed_job_ids` LONGTEXT NOT NULL,
    `options` MEDIUMTEXT NULL,
    `cancelled_at` INT NULL DEFAULT NULL,
    `created_at` INT NOT NULL,
    `finished_at` INT NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `failed_jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `uuid` VARCHAR(255) NOT NULL,
    `connection` TEXT NOT NULL,
    `queue` TEXT NOT NULL,
    `payload` LONGTEXT NOT NULL,
    `exception` LONGTEXT NOT NULL,
    `failed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `members` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `member_code` VARCHAR(255) NOT NULL,
    `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `full_name` VARCHAR(255) NOT NULL,
    `father_name` VARCHAR(255) NULL DEFAULT NULL,
    `mother_name` VARCHAR(255) NULL DEFAULT NULL,
    `date_of_birth` DATE NULL DEFAULT NULL,
    `mobile` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NULL DEFAULT NULL,
    `profession` VARCHAR(255) NULL DEFAULT NULL,
    `status` VARCHAR(255) NOT NULL DEFAULT 'pending',
    `reviewed_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `reviewed_at` TIMESTAMP NULL DEFAULT NULL,
    `review_notes` TEXT NULL,
    `committed_share_quantity` DECIMAL(20,4) NULL DEFAULT NULL,
    `nid_document_path` VARCHAR(255) NULL DEFAULT NULL,
    `profile_image_path` VARCHAR(255) NULL DEFAULT NULL,
    `signature_image_path` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `members_member_code_unique` (`member_code`),
    KEY `members_user_id_foreign` (`user_id`),
    KEY `members_reviewed_by_foreign` (`reviewed_by`),
    CONSTRAINT `members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `members_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nav_rates` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nav_per_share` DECIMAL(20,4) NOT NULL,
    `effective_date` DATE NOT NULL,
    `status` VARCHAR(255) NOT NULL DEFAULT 'draft',
    `calculation_mode` VARCHAR(255) NOT NULL DEFAULT 'manual',
    `total_assets` DECIMAL(20,4) NULL DEFAULT NULL,
    `total_liabilities` DECIMAL(20,4) NULL DEFAULT NULL,
    `active_share_count` DECIMAL(20,4) NULL DEFAULT NULL,
    `created_by` BIGINT UNSIGNED NOT NULL,
    `approved_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `approved_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `nav_rates_status_effective_date_index` (`status`, `effective_date`),
    KEY `nav_rates_created_by_foreign` (`created_by`),
    KEY `nav_rates_approved_by_foreign` (`approved_by`),
    CONSTRAINT `nav_rates_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `nav_rates_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `share_transactions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `member_id` BIGINT UNSIGNED NOT NULL,
    `quantity` DECIMAL(20,4) NOT NULL,
    `nav_per_share` DECIMAL(20,4) NOT NULL,
    `nav_rate_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `gross_amount` DECIMAL(20,4) NOT NULL,
    `payment_method` VARCHAR(255) NOT NULL,
    `payment_reference` VARCHAR(255) NOT NULL,
    `status` VARCHAR(255) NOT NULL DEFAULT 'pending',
    `created_by` BIGINT UNSIGNED NOT NULL,
    `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `approved_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `reviewed_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `approved_at` TIMESTAMP NULL DEFAULT NULL,
    `reviewed_at` TIMESTAMP NULL DEFAULT NULL,
    `review_notes` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `share_transactions_payment_reference_unique` (`payment_reference`),
    KEY `share_transactions_member_id_foreign` (`member_id`),
    KEY `share_transactions_created_by_foreign` (`created_by`),
    KEY `share_transactions_updated_by_foreign` (`updated_by`),
    KEY `share_transactions_approved_by_foreign` (`approved_by`),
    KEY `share_transactions_reviewed_by_foreign` (`reviewed_by`),
    KEY `share_transactions_nav_rate_id_foreign` (`nav_rate_id`),
    CONSTRAINT `share_transactions_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
    CONSTRAINT `share_transactions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `share_transactions_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `share_transactions_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`),
    CONSTRAINT `share_transactions_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `share_transactions_nav_rate_id_foreign` FOREIGN KEY (`nav_rate_id`) REFERENCES `nav_rates` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `share_transfers` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `from_member_id` BIGINT UNSIGNED NOT NULL,
    `to_member_id` BIGINT UNSIGNED NOT NULL,
    `quantity` DECIMAL(20,4) NOT NULL,
    `reason` TEXT NOT NULL,
    `status` VARCHAR(255) NOT NULL DEFAULT 'pending',
    `created_by` BIGINT UNSIGNED NOT NULL,
    `reviewed_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `reviewed_at` TIMESTAMP NULL DEFAULT NULL,
    `review_notes` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `share_transfers_status_created_at_index` (`status`, `created_at`),
    KEY `share_transfers_from_member_id_foreign` (`from_member_id`),
    KEY `share_transfers_to_member_id_foreign` (`to_member_id`),
    KEY `share_transfers_created_by_foreign` (`created_by`),
    KEY `share_transfers_reviewed_by_foreign` (`reviewed_by`),
    CONSTRAINT `share_transfers_from_member_id_foreign` FOREIGN KEY (`from_member_id`) REFERENCES `members` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `share_transfers_to_member_id_foreign` FOREIGN KEY (`to_member_id`) REFERENCES `members` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `share_transfers_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `share_transfers_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `accounts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(255) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `type` VARCHAR(255) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `accounts_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `journal_entries` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `voucher_number` VARCHAR(255) NOT NULL,
    `voucher_type` VARCHAR(255) NOT NULL,
    `transaction_date` DATE NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `status` VARCHAR(255) NOT NULL DEFAULT 'draft',
    `source_type` VARCHAR(255) NULL DEFAULT NULL,
    `source_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `created_by` BIGINT UNSIGNED NOT NULL,
    `approved_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `posted_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `journal_entries_voucher_number_unique` (`voucher_number`),
    KEY `journal_entries_created_by_foreign` (`created_by`),
    KEY `journal_entries_approved_by_foreign` (`approved_by`),
    CONSTRAINT `journal_entries_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `journal_entries_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `journal_entry_lines` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `journal_entry_id` BIGINT UNSIGNED NOT NULL,
    `account_id` BIGINT UNSIGNED NOT NULL,
    `debit` DECIMAL(20,4) NOT NULL DEFAULT 0,
    `credit` DECIMAL(20,4) NOT NULL DEFAULT 0,
    `description` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `journal_entry_lines_journal_entry_id_foreign` (`journal_entry_id`),
    KEY `journal_entry_lines_account_id_foreign` (`account_id`),
    CONSTRAINT `journal_entry_lines_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE CASCADE,
    CONSTRAINT `journal_entry_lines_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `action` VARCHAR(255) NOT NULL,
    `entity_type` VARCHAR(255) NOT NULL,
    `entity_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `details` TEXT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `audit_logs_user_id_foreign` (`user_id`),
    CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `system_settings` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `key` VARCHAR(255) NOT NULL,
    `value` TEXT NULL,
    `group` VARCHAR(255) NOT NULL DEFAULT 'general',
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `system_settings_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_module_permissions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `role` VARCHAR(255) NOT NULL,
    `module_key` VARCHAR(255) NOT NULL,
    `can_view` TINYINT(1) NOT NULL DEFAULT 0,
    `can_post` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `role_module_permissions_role_module_key_unique` (`role`, `module_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `member_nominees` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `member_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `relationship` VARCHAR(255) NOT NULL,
    `mobile` VARCHAR(30) NOT NULL,
    `nid_number` VARCHAR(50) NOT NULL,
    `percentage` DECIMAL(5,2) NOT NULL,
    `photo_path` VARCHAR(255) NOT NULL,
    `nid_document_path` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `member_nominees_member_id_foreign` (`member_id`),
    CONSTRAINT `member_nominees_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `migrations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `migration` VARCHAR(255) NOT NULL,
    `batch` INT NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `migrations` (`migration`, `batch`) VALUES
('0001_01_01_000000_create_users_table', 1),
('0001_01_01_000001_create_cache_table', 1),
('0001_01_01_000002_create_jobs_table', 1),
('2026_12_10_000001_create_erp_core_tables', 1),
('2026_12_10_000002_create_system_settings', 1),
('2026_12_11_000001_extend_share_reviews', 2),
('2026_12_11_000002_add_member_review_fields', 2),
('2026_12_11_000003_create_role_module_permissions', 2),
('2026_12_11_000004_add_application_documents_and_commitment', 2),
('2026_12_11_000005_create_member_nominees_table', 2),
('2026_12_12_000002_add_voucher_posting_permission', 3),
('2026_12_12_000003_create_nav_rates_and_link_share_transactions', 3),
('2026_12_12_000004_add_nav_calculation_snapshot', 4),
('2026_12_12_000005_create_share_transfers_table', 5);

INSERT INTO `users` (`name`, `email`, `password`, `role`, `status`, `created_at`, `updated_at`)
SELECT 'Trust Alliance Admin', 'admin@trustalliance.local',
       '$2y$10$OGdp/qdl4mKNS3fVBjZRsuVjCGMf885BVpWx..i6BupTKc6UvGBcu',
       'Super Admin', 'active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (
    SELECT 1 FROM `users` WHERE `email` = 'admin@trustalliance.local'
);

INSERT INTO `nav_rates`
    (`nav_per_share`, `effective_date`, `status`, `calculation_mode`, `created_by`, `created_at`, `updated_at`)
SELECT 1000.0000, CURRENT_DATE, 'draft', 'manual', `id`, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM `users`
WHERE `email` = 'admin@trustalliance.local'
  AND NOT EXISTS (SELECT 1 FROM `nav_rates`);

INSERT IGNORE INTO `accounts` (`code`, `name`, `type`, `is_active`, `created_at`, `updated_at`) VALUES
('1000', 'Cash on Hand', 'asset', 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
('1010', 'Bank Accounts', 'asset', 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
('3000', 'Members'' Share Capital', 'equity', 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
('4000', 'Investment Income', 'income', 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
('5000', 'Administration Expense', 'expense', 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

INSERT IGNORE INTO `members` (`member_code`, `full_name`, `mobile`, `status`, `created_at`, `updated_at`)
VALUES ('TA-0001', 'Demo Member', '01700000000', 'active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

INSERT IGNORE INTO `role_module_permissions`
    (`role`, `module_key`, `can_view`, `created_at`, `updated_at`)
SELECT roles.role, modules.module_key,
       CASE
           WHEN roles.role = 'Founder / Committee' THEN 1
           WHEN roles.role = 'Treasurer' AND modules.module_key IN
               ('dashboard', 'approvals', 'members', 'applications', 'shares', 'register', 'nav', 'accounting', 'accounts', 'vouchers', 'ledger', 'bank', 'projects', 'governance', 'withdrawals', 'reports') THEN 1
           WHEN roles.role = 'Accountant' AND modules.module_key IN
               ('dashboard', 'approvals', 'shares', 'accounting', 'accounts', 'vouchers', 'ledger', 'bank', 'reports') THEN 1
           WHEN roles.role = 'Operator' AND modules.module_key IN
               ('dashboard', 'members', 'applications', 'shares') THEN 1
           WHEN roles.role = 'Auditor' AND modules.module_key IN
               ('dashboard', 'approvals', 'members', 'register', 'nav', 'accounting', 'accounts', 'vouchers', 'ledger', 'bank', 'projects', 'governance', 'withdrawals', 'reports') THEN 1
           WHEN roles.role = 'Member' AND modules.module_key = 'dashboard' THEN 1
           ELSE 0
       END,
       CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM (
    SELECT 'Founder / Committee' AS role UNION ALL
    SELECT 'Treasurer' UNION ALL
    SELECT 'Accountant' UNION ALL
    SELECT 'Operator' UNION ALL
    SELECT 'Auditor' UNION ALL
    SELECT 'Member'
) AS roles
CROSS JOIN (
    SELECT 'dashboard' AS module_key UNION ALL
    SELECT 'approvals' UNION ALL
    SELECT 'members' UNION ALL
    SELECT 'applications' UNION ALL
    SELECT 'kyc' UNION ALL
    SELECT 'status' UNION ALL
    SELECT 'shares' UNION ALL
    SELECT 'register' UNION ALL
    SELECT 'nav' UNION ALL
    SELECT 'accounting' UNION ALL
    SELECT 'accounts' UNION ALL
    SELECT 'vouchers' UNION ALL
    SELECT 'ledger' UNION ALL
    SELECT 'bank' UNION ALL
    SELECT 'projects' UNION ALL
    SELECT 'governance' UNION ALL
    SELECT 'withdrawals' UNION ALL
    SELECT 'reports'
) AS modules;

SET FOREIGN_KEY_CHECKS = 1;
