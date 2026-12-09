-- ShieldLearn database schema: the 10 tables of the data dictionary (section 4.5.1).
--
-- WARNING: importing this file DROPS the existing ShieldLearn tables and all
-- their data, so you can re-import it any time to start fresh.
-- Import order: 1) schema.sql   2) seed.sql

CREATE DATABASE IF NOT EXISTS shieldlearn
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE shieldlearn;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS audit_log, attempt_answer, attempt, progress, assignment,
                     question, quiz, module, `user`, tenant;
SET FOREIGN_KEY_CHECKS = 1;

-- One row per SME registered on the platform.
CREATE TABLE tenant (
  tenant_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(150) NOT NULL,
  status      VARCHAR(20) NOT NULL DEFAULT 'active',  -- 'active' or 'suspended'
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (tenant_id),
  UNIQUE KEY uq_tenant_name (name),
  CONSTRAINT chk_tenant_status CHECK (status IN ('active','suspended'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- All three roles. tenant_id is NULL only for the Platform Administrator.
CREATE TABLE `user` (
  user_id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id       INT UNSIGNED NULL,
  full_name       VARCHAR(120) NOT NULL,
  email           VARCHAR(190) NOT NULL,
  password_hash   VARCHAR(255) NOT NULL,
  role            VARCHAR(20) NOT NULL,            -- 'platform_admin', 'sme_admin' or 'employee'
  status          VARCHAR(20) NOT NULL DEFAULT 'active',  -- 'active' or 'disabled'
  failed_attempts INT NOT NULL DEFAULT 0,          -- account lockout: wrong passwords in a row
  locked_until    DATETIME NULL DEFAULT NULL,      -- account lockout: no login before this time
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_user_email (email),
  UNIQUE KEY uq_user_tenant (tenant_id, user_id),  -- used by fk_assignment_tenant_user below
  CONSTRAINT fk_user_tenant FOREIGN KEY (tenant_id) REFERENCES tenant (tenant_id),
  -- The database itself refuses an unknown role or status...
  CONSTRAINT chk_user_role CHECK (role IN ('platform_admin','sme_admin','employee')),
  CONSTRAINT chk_user_status CHECK (status IN ('active','disabled')),
  -- ...and an SME user without a tenant.
  CONSTRAINT chk_user_tenant CHECK (
    (role = 'platform_admin' AND tenant_id IS NULL) OR
    (role <> 'platform_admin' AND tenant_id IS NOT NULL)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Platform-wide training content (not owned by any tenant).
CREATE TABLE module (
  module_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title       VARCHAR(150) NOT NULL,
  topic       VARCHAR(60)  NOT NULL,
  description TEXT NULL,
  video_path  VARCHAR(255) NOT NULL,               -- random file name inside storage/videos
  duration    INT NULL,                            -- length of the video in seconds
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (module_id),
  KEY idx_module_topic (topic)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quiz (
  quiz_id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  module_id      INT UNSIGNED NOT NULL,
  title          VARCHAR(150) NOT NULL,
  pass_mark      INT NOT NULL DEFAULT 50,          -- percentage needed to pass
  question_count INT NOT NULL,
  PRIMARY KEY (quiz_id),
  UNIQUE KEY uq_quiz_module (module_id),           -- one quiz per module
  CONSTRAINT fk_quiz_module FOREIGN KEY (module_id) REFERENCES module (module_id),
  CONSTRAINT chk_quiz_pass_mark CHECK (pass_mark BETWEEN 0 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE question (
  question_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  quiz_id        INT UNSIGNED NOT NULL,
  question_text  TEXT NOT NULL,
  option_a       VARCHAR(255) NOT NULL,
  option_b       VARCHAR(255) NOT NULL,
  option_c       VARCHAR(255) NULL,                -- NULL for a 2-option (true/false) question
  option_d       VARCHAR(255) NULL,
  correct_option CHAR(1) NOT NULL,                 -- 'A' to 'D', never sent to the browser
  PRIMARY KEY (question_id),
  KEY idx_question_quiz (quiz_id),
  CONSTRAINT fk_question_quiz FOREIGN KEY (quiz_id) REFERENCES quiz (quiz_id),
  CONSTRAINT chk_question_correct CHECK (correct_option IN ('A','B','C','D')),
  -- The correct answer cannot be an option that was left empty.
  CONSTRAINT chk_question_options CHECK (
    (correct_option <> 'C' OR option_c IS NOT NULL) AND
    (correct_option <> 'D' OR option_d IS NOT NULL)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE assignment (
  assignment_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id     INT UNSIGNED NOT NULL,
  module_id     INT UNSIGNED NOT NULL,
  user_id       INT UNSIGNED NOT NULL,
  assigned_date DATETIME NOT NULL,
  due_date      DATE NULL,
  PRIMARY KEY (assignment_id),
  UNIQUE KEY uq_assignment (tenant_id, module_id, user_id),
  KEY idx_assignment_tenant_user (tenant_id, user_id),
  KEY idx_assignment_module (module_id),
  KEY idx_assignment_user (user_id),
  CONSTRAINT fk_assignment_tenant FOREIGN KEY (tenant_id) REFERENCES tenant (tenant_id),
  CONSTRAINT fk_assignment_module FOREIGN KEY (module_id) REFERENCES module (module_id),
  CONSTRAINT fk_assignment_user   FOREIGN KEY (user_id)   REFERENCES `user` (user_id),
  -- Tenant separation enforced by the database: the employee must belong to
  -- the same tenant as the assignment, even if the PHP code had a bug.
  CONSTRAINT fk_assignment_tenant_user
    FOREIGN KEY (tenant_id, user_id) REFERENCES `user` (tenant_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE progress (
  progress_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        INT UNSIGNED NOT NULL,
  module_id      INT UNSIGNED NOT NULL,
  video_watched  TINYINT(1) NOT NULL DEFAULT 0,
  quiz_passed    TINYINT(1) NOT NULL DEFAULT 0,
  completed_date DATETIME NULL,
  PRIMARY KEY (progress_id),
  UNIQUE KEY uq_progress_user_module (user_id, module_id),
  KEY idx_progress_module (module_id),
  CONSTRAINT fk_progress_user   FOREIGN KEY (user_id)   REFERENCES `user` (user_id),
  CONSTRAINT fk_progress_module FOREIGN KEY (module_id) REFERENCES module (module_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attempt (
  attempt_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  quiz_id      INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED NOT NULL,
  score        INT NOT NULL,                       -- score as a percentage, calculated on the server
  status       VARCHAR(10) NOT NULL,               -- 'passed' or 'failed'
  attempt_date DATETIME NOT NULL,
  PRIMARY KEY (attempt_id),
  KEY idx_attempt_quiz (quiz_id),
  KEY idx_attempt_user (user_id),
  CONSTRAINT fk_attempt_quiz FOREIGN KEY (quiz_id) REFERENCES quiz (quiz_id),
  CONSTRAINT fk_attempt_user FOREIGN KEY (user_id) REFERENCES `user` (user_id),
  CONSTRAINT chk_attempt_score CHECK (score BETWEEN 0 AND 100),
  CONSTRAINT chk_attempt_status CHECK (status IN ('passed','failed'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attempt_answer (
  answer_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  attempt_id      INT UNSIGNED NOT NULL,
  question_id     INT UNSIGNED NOT NULL,
  selected_option CHAR(1) NOT NULL,                -- 'A' to 'D'
  is_correct      TINYINT(1) NOT NULL,
  PRIMARY KEY (answer_id),
  UNIQUE KEY uq_answer_attempt_question (attempt_id, question_id),
  KEY idx_answer_question (question_id),
  CONSTRAINT fk_answer_attempt  FOREIGN KEY (attempt_id)  REFERENCES attempt (attempt_id),
  CONSTRAINT fk_answer_question FOREIGN KEY (question_id) REFERENCES question (question_id),
  CONSTRAINT chk_answer_option CHECK (selected_option IN ('A','B','C','D'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tenant_id is NULL for actions by the Platform Administrator. Both tenant_id and
-- user_id are NULL for a failed login with an unknown email.
CREATE TABLE audit_log (
  log_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id  INT UNSIGNED NULL,
  user_id    INT UNSIGNED NULL,
  action     VARCHAR(60)  NOT NULL,                -- e.g. login_success, user_created
  detail     VARCHAR(255) NULL,
  ip_address VARCHAR(45)  NULL,                    -- long enough for IPv6
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (log_id),
  KEY idx_audit_tenant_time (tenant_id, created_at),
  KEY idx_audit_user (user_id),
  KEY idx_audit_ip_time (ip_address, created_at),   -- failed logins per IP (login throttle)
  CONSTRAINT fk_audit_tenant FOREIGN KEY (tenant_id) REFERENCES tenant (tenant_id),
  CONSTRAINT fk_audit_user   FOREIGN KEY (user_id)   REFERENCES `user` (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
