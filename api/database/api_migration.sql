-- Additive API v1 schema for the existing fall detection database.
CREATE TABLE IF NOT EXISTS api_clients (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id VARCHAR(80) NOT NULL,
  client_secret_hash VARCHAR(255) NOT NULL,
  device_id BIGINT UNSIGNED NOT NULL,
  client_name VARCHAR(100) NOT NULL,
  status ENUM('active','disabled') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  last_used_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_api_client_id (client_id), KEY idx_api_client_device (device_id),
  CONSTRAINT fk_api_client_device FOREIGN KEY (device_id) REFERENCES devices(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS api_access_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  api_client_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  revoked_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_used_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_api_token_hash (token_hash), KEY idx_api_token_client_expiry (api_client_id, expires_at),
  CONSTRAINT fk_api_token_client FOREIGN KEY (api_client_id) REFERENCES api_clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS api_activity_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_name VARCHAR(100) NOT NULL,
  recorded_at DATETIME NOT NULL,
  activity VARCHAR(100) NOT NULL DEFAULT '',
  payload_json LONGTEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_activity_device_recorded (device_name, recorded_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reset state belongs to PHP; existing alarm/event records remain intact.
ALTER TABLE fall_alarms
  ADD COLUMN reset_at DATETIME DEFAULT NULL,
  ADD COLUMN reset_reason VARCHAR(255) DEFAULT NULL;
