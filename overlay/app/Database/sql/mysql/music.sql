CREATE TABLE music (
  id CHAR(36) NOT NULL PRIMARY KEY,
  title VARCHAR(200) NOT NULL, slug VARCHAR(220) NOT NULL, description TEXT NULL,
  composer_id CHAR(36) NULL, artist_id CHAR(36) NULL, genre_id CHAR(36) NULL,
  language VARCHAR(40) NOT NULL DEFAULT 'English',
  status VARCHAR(20) NOT NULL DEFAULT 'draft',
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  view_count BIGINT NOT NULL DEFAULT 0, download_count BIGINT NOT NULL DEFAULT 0,
  published_at DATETIME NULL, uploaded_by CHAR(36) NULL, metadata JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  UNIQUE KEY music_slug (slug),
  KEY music_status_published (status, published_at), KEY music_downloads (download_count), KEY music_featured (is_featured),
  FULLTEXT KEY music_search (title, description),
  CONSTRAINT music_composer_fk FOREIGN KEY (composer_id) REFERENCES composers (id) ON DELETE SET NULL,
  CONSTRAINT music_artist_fk FOREIGN KEY (artist_id) REFERENCES artists (id) ON DELETE SET NULL,
  CONSTRAINT music_genre_fk FOREIGN KEY (genre_id) REFERENCES genres (id) ON DELETE SET NULL,
  CONSTRAINT music_user_fk FOREIGN KEY (uploaded_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT music_status_chk CHECK (status IN ('draft','pending','published','rejected','unpublished'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
-- //
CREATE TABLE lyrics (
  id CHAR(36) NOT NULL PRIMARY KEY, music_id CHAR(36) NOT NULL,
  language VARCHAR(40) NOT NULL DEFAULT 'English', content LONGTEXT NOT NULL, annotations JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  UNIQUE KEY lyrics_music_lang (music_id, language),
  FULLTEXT KEY lyrics_search (content),
  CONSTRAINT lyrics_music_fk FOREIGN KEY (music_id) REFERENCES music (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
-- //
CREATE TABLE music_documents (
  id CHAR(36) NOT NULL PRIMARY KEY, music_id CHAR(36) NOT NULL,
  document_title VARCHAR(200) NOT NULL, description TEXT NULL,
  original_filename VARCHAR(255) NOT NULL, mime_type VARCHAR(120) NOT NULL, file_extension VARCHAR(10) NOT NULL,
  file_size BIGINT NOT NULL, file_data LONGBLOB NOT NULL, checksum CHAR(64) NOT NULL,
  document_type VARCHAR(30) NOT NULL DEFAULT 'other', visibility VARCHAR(10) NOT NULL DEFAULT 'public',
  download_count BIGINT NOT NULL DEFAULT 0, uploaded_by CHAR(36) NULL, metadata JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  KEY md_music (music_id), KEY md_checksum (checksum),
  CONSTRAINT md_music_fk FOREIGN KEY (music_id) REFERENCES music (id) ON DELETE CASCADE,
  CONSTRAINT md_user_fk FOREIGN KEY (uploaded_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT md_ext_chk CHECK (file_extension IN ('pdf','doc','docx','odt','txt','jpg','jpeg','png')),
  CONSTRAINT md_size_chk CHECK (file_size > 0 AND file_size <= 20971520),
  CONSTRAINT md_type_chk CHECK (document_type IN ('lyrics_pdf','sheet_music','chord_sheet','notes','arrangement','choir_practice','other')),
  CONSTRAINT md_vis_chk CHECK (visibility IN ('public','members','private'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
-- //
CREATE TABLE music_images (
  id CHAR(36) NOT NULL PRIMARY KEY, music_id CHAR(36) NOT NULL,
  kind VARCHAR(10) NOT NULL DEFAULT 'cover',
  original_filename VARCHAR(255) NOT NULL, mime_type VARCHAR(120) NOT NULL, file_extension VARCHAR(10) NOT NULL,
  file_size BIGINT NOT NULL, file_data LONGBLOB NOT NULL, checksum CHAR(64) NOT NULL, uploaded_by CHAR(36) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  KEY mi_music_kind (music_id, kind),
  CONSTRAINT mi_music_fk FOREIGN KEY (music_id) REFERENCES music (id) ON DELETE CASCADE,
  CONSTRAINT mi_user_fk FOREIGN KEY (uploaded_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT mi_kind_chk CHECK (kind IN ('cover','gallery')),
  CONSTRAINT mi_ext_chk CHECK (file_extension IN ('jpg','jpeg','png')),
  CONSTRAINT mi_size_chk CHECK (file_size > 0 AND file_size <= 5242880)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
-- //
CREATE TABLE music_categories (
  music_id CHAR(36) NOT NULL, category_id CHAR(36) NOT NULL,
  PRIMARY KEY (music_id, category_id), KEY mc_category (category_id),
  CONSTRAINT mc_music_fk FOREIGN KEY (music_id) REFERENCES music (id) ON DELETE CASCADE,
  CONSTRAINT mc_cat_fk FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
