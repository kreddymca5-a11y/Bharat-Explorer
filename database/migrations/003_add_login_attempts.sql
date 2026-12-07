-- ========================================================
-- BHARAT EXPLORER
-- Migration 003: Login Attempt Rate Limiting
-- ========================================================

CREATE TABLE IF NOT EXISTS `login_attempts` (

    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `login_type` ENUM('user', 'admin') NOT NULL,

    `scope` ENUM(
        'account',
        'ip',
        'account_ip'
    ) NOT NULL,

    `identifier_hash` CHAR(64)
        CHARACTER SET ascii
        COLLATE ascii_bin NOT NULL,

    `attempt_count` INT UNSIGNED
        NOT NULL DEFAULT 0,

    `window_started_at` DATETIME NOT NULL,

    `blocked_until` DATETIME DEFAULT NULL,

    `updated_at` DATETIME NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uq_login_attempt_scope` (
        `login_type`,
        `scope`,
        `identifier_hash`
    ),

    KEY `idx_login_attempt_blocked` (
        `blocked_until`
    ),

    KEY `idx_login_attempt_updated` (
        `updated_at`
    )

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- END OF MIGRATION 003
-- ========================================================