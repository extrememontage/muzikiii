CREATE TABLE favorites (
  user_id CHAR(36) NOT NULL, music_id CHAR(36) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, music_id),
  CONSTRAINT fav_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fav_music_fk FOREIGN KEY (music_id) REFERENCES music (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
-- //
CREATE TABLE downloads (
  id CHAR(36) NOT NULL PRIMARY KEY, music_id CHAR(36) NOT NULL, document_id CHAR(36) NULL, user_id CHAR(36) NULL,
  ip_hash CHAR(64) NULL, user_agent VARCHAR(255) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY dl_music_date (music_id, created_at), KEY dl_date (created_at),
  CONSTRAINT dl_music_fk FOREIGN KEY (music_id) REFERENCES music (id) ON DELETE CASCADE,
  CONSTRAINT dl_doc_fk FOREIGN KEY (document_id) REFERENCES music_documents (id) ON DELETE SET NULL,
  CONSTRAINT dl_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
