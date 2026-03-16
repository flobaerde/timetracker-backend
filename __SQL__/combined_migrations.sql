-- SQL Migrations Consolidated Script
-- This script combines all migration steps which are necessary for the WebApp.

-- 1. Add is_homeoffice to locations
ALTER TABLE locations
    ADD COLUMN is_homeoffice BOOLEAN DEFAULT FALSE;

-- 2. BaseApp Integration: Extend users table
ALTER TABLE users
    ADD COLUMN email              VARCHAR(255) UNIQUE AFTER username,
    ADD COLUMN role               ENUM ('user', 'admin', 'superadmin') DEFAULT 'user' AFTER last_name,
    ADD COLUMN is_active          BOOLEAN                              DEFAULT TRUE AFTER role,
    ADD COLUMN email_verified     BOOLEAN                              DEFAULT FALSE AFTER is_active,
    ADD COLUMN is_approved        BOOLEAN                              DEFAULT FALSE AFTER email_verified,
    ADD COLUMN verification_token VARCHAR(255)                         DEFAULT NULL AFTER is_approved,
    ADD COLUMN two_factor_enabled BOOLEAN                              DEFAULT FALSE AFTER verification_token,
    ADD COLUMN two_factor_secret  VARCHAR(255)                         DEFAULT NULL AFTER two_factor_enabled,
    ADD COLUMN avatar_path        VARCHAR(255)                         DEFAULT NULL AFTER two_factor_secret,
    ADD COLUMN created_at         TIMESTAMP                            DEFAULT CURRENT_TIMESTAMP AFTER avatar_path;

-- 3. Set existing users to superadmin for initial setup
UPDATE users
SET role           = 'superadmin',
    is_active      = 1,
    email_verified = 1,
    is_approved    = 1;

-- 4. Create password_history table
CREATE TABLE IF NOT EXISTS password_history
(
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT          NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

-- 5. Public Holidays and User States (Reference Table)
CREATE TABLE IF NOT EXISTS `public_holidays`
(
    `id`     INT AUTO_INCREMENT PRIMARY KEY,
    `date`   DATE         NOT NULL,
    `county` VARCHAR(3)   NOT NULL, -- 'ALL', 'BW', 'BY', 'BE', 'BB', 'HB', 'HH', 'HE', 'MV', 'NI', 'NW', 'RP', 'SL', 'SN', 'ST', 'SH', 'TH'
    `name`   VARCHAR(255) NOT NULL,
    INDEX `idx_date_county` (`date`, `county`)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_states`
(
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`    INT        NOT NULL,
    `county`     VARCHAR(3) NOT NULL,
    `valid_from` DATE       NOT NULL,
    `valid_to`   DATE DEFAULT NULL, -- NULL bedeutet aktuell gültig
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_user_validity` (`user_id`, `valid_from`, `valid_to`)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- 6. NoWorkingDays Migration (Vacation, illness, etc.)
CREATE TABLE IF NOT EXISTS `noworkingdays`
(
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`    INT                                             NOT NULL,
    `start_date` DATE                                            NOT NULL,
    `end_date`   DATE DEFAULT NULL,
    `type`       ENUM ('vacation','illness','overtimeReduction') NOT NULL,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_start_date` (`start_date`),
    INDEX `idx_type` (`type`)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- 7. Correction of county column length (if needed)
-- Since we already defined it as VARCHAR(3) above, this is for existing structures.
ALTER TABLE public_holidays
    MODIFY county VARCHAR(3) NOT NULL;
ALTER TABLE user_states
    MODIFY county VARCHAR(3) NOT NULL;

-- 7. Password Reset Table
CREATE TABLE IF NOT EXISTS password_resets
(
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME     NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);
