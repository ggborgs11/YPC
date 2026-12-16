-- YPC Central Identity schema. Import into a NEW database; do not run against Carpass or MIS databases.
CREATE TABLE ypc_users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(160) NOT NULL,
  username VARCHAR(80) NOT NULL,
  email VARCHAR(190) NULL,
  password_hash VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  mfa_required TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ypc_username (username),
  UNIQUE KEY uq_ypc_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ypc_account_links (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ypc_user_id BIGINT UNSIGNED NOT NULL,
  application_key ENUM('carpass','mis') NOT NULL,
  application_user_id BIGINT UNSIGNED NOT NULL,
  linked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_app_user (application_key, application_user_id),
  UNIQUE KEY uq_ypc_app (ypc_user_id, application_key),
  CONSTRAINT fk_ypc_link_user FOREIGN KEY (ypc_user_id) REFERENCES ypc_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ypc_password_setup_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ypc_user_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_setup_token_hash (token_hash),
  KEY idx_setup_user (ypc_user_id, expires_at),
  CONSTRAINT fk_setup_user FOREIGN KEY (ypc_user_id) REFERENCES ypc_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ypc_sso_codes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code_hash CHAR(64) NOT NULL,
  ypc_user_id BIGINT UNSIGNED NOT NULL,
  audience ENUM('carpass','mis') NOT NULL,
  expires_at DATETIME NOT NULL,
  consumed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sso_code_hash (code_hash),
  KEY idx_sso_expiry (expires_at),
  CONSTRAINT fk_sso_user FOREIGN KEY (ypc_user_id) REFERENCES ypc_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ypc_login_audit (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ypc_user_id BIGINT UNSIGNED NULL,
  username_attempted VARCHAR(80) NOT NULL,
  event_type ENUM('login_success','login_failed','logout','password_setup','sso_issued','sso_consumed') NOT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_user_date (ypc_user_id, created_at),
  CONSTRAINT fk_audit_user FOREIGN KEY (ypc_user_id) REFERENCES ypc_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
