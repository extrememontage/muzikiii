CREATE TABLE upload_submissions (
  id CHAR(36) NOT NULL PRIMARY KEY, music_id CHAR(36) NOT NULL, submitted_by CHAR(36) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending', authorization_confirmed TINYINT(1) NOT NULL,
  reviewed_by CHAR(36) NULL, review_notes TEXT NULL, reviewed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY submissions_status (status, created_at),
  CONSTRAINT us_music_fk FOREIGN KEY (music_id) REFERENCES music (id) ON DELETE CASCADE,
  CONSTRAINT us_user_fk FOREIGN KEY (submitted_by) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT us_reviewer_fk FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT us_status_chk CHECK (status IN ('pending','approved','rejected','changes_requested')),
  CONSTRAINT us_auth_chk CHECK (authorization_confirmed = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
-- //
CREATE TABLE activity_logs (
  id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id CHAR(36) NULL, action VARCHAR(80) NOT NULL,
  entity_type VARCHAR(50) NULL, entity_id CHAR(36) NULL, ip_address VARCHAR(45) NULL, metadata JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY al_user (user_id, created_at), KEY al_action (action, created_at),
  CONSTRAINT al_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
-- //
CREATE TABLE website_settings (
  setting_key VARCHAR(100) NOT NULL PRIMARY KEY, setting_value JSON NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
