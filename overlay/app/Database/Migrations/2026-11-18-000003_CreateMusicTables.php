<?php

namespace App\Database\Migrations;

use App\Database\SqlMigration;

class CreateMusicTables extends SqlMigration
{
    public function up(): void
    {
        $this->runSql(<<<'SQL'
CREATE TABLE music (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  title varchar(200) NOT NULL, slug varchar(220) NOT NULL UNIQUE, description text,
  composer_id uuid REFERENCES composers(id) ON DELETE SET NULL,
  artist_id uuid REFERENCES artists(id) ON DELETE SET NULL,
  genre_id uuid REFERENCES genres(id) ON DELETE SET NULL,
  language varchar(40) NOT NULL DEFAULT 'English',
  status varchar(20) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','pending','published','rejected','unpublished')),
  is_featured boolean NOT NULL DEFAULT false,
  view_count bigint NOT NULL DEFAULT 0, download_count bigint NOT NULL DEFAULT 0,
  published_at timestamptz, uploaded_by uuid REFERENCES users(id) ON DELETE SET NULL,
  metadata jsonb NOT NULL DEFAULT '{}',
  search_vector tsvector GENERATED ALWAYS AS (to_tsvector('simple', coalesce(title,'') || ' ' || coalesce(description,''))) STORED,
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now(), deleted_at timestamptz
)
-- //
CREATE INDEX music_status_published ON music (status, published_at DESC) WHERE deleted_at IS NULL
-- //
CREATE INDEX music_search ON music USING gin (search_vector)
-- //
CREATE INDEX music_title_trgm ON music USING gin (title gin_trgm_ops)
-- //
CREATE INDEX music_downloads ON music (download_count DESC)
-- //
CREATE INDEX music_featured ON music (is_featured) WHERE is_featured
-- //
CREATE TABLE lyrics (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  music_id uuid NOT NULL REFERENCES music(id) ON DELETE CASCADE,
  language varchar(40) NOT NULL DEFAULT 'English', content text NOT NULL,
  annotations jsonb NOT NULL DEFAULT '[]',
  search_vector tsvector GENERATED ALWAYS AS (to_tsvector('simple', coalesce(content,''))) STORED,
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now(), deleted_at timestamptz,
  UNIQUE (music_id, language)
)
-- //
CREATE INDEX lyrics_search ON lyrics USING gin (search_vector)
-- //
CREATE TABLE music_documents (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  music_id uuid NOT NULL REFERENCES music(id) ON DELETE CASCADE,
  document_title varchar(200) NOT NULL, description text,
  original_filename varchar(255) NOT NULL, mime_type varchar(120) NOT NULL,
  file_extension varchar(10) NOT NULL CHECK (file_extension IN ('pdf','doc','docx','odt','txt','jpg','jpeg','png')),
  file_size bigint NOT NULL CHECK (file_size > 0 AND file_size <= 20971520),
  file_data bytea NOT NULL, checksum char(64) NOT NULL,
  document_type varchar(30) NOT NULL DEFAULT 'other'
    CHECK (document_type IN ('lyrics_pdf','sheet_music','chord_sheet','notes','arrangement','choir_practice','other')),
  visibility varchar(10) NOT NULL DEFAULT 'public' CHECK (visibility IN ('public','members','private')),
  download_count bigint NOT NULL DEFAULT 0, uploaded_by uuid REFERENCES users(id) ON DELETE SET NULL,
  metadata jsonb NOT NULL DEFAULT '{}',
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now(), deleted_at timestamptz
)
-- //
CREATE INDEX music_documents_music ON music_documents (music_id) WHERE deleted_at IS NULL
-- //
CREATE INDEX music_documents_checksum ON music_documents (checksum)
-- //
CREATE TABLE music_images (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  music_id uuid NOT NULL REFERENCES music(id) ON DELETE CASCADE,
  kind varchar(10) NOT NULL DEFAULT 'cover' CHECK (kind IN ('cover','gallery')),
  original_filename varchar(255) NOT NULL, mime_type varchar(120) NOT NULL,
  file_extension varchar(10) NOT NULL CHECK (file_extension IN ('jpg','jpeg','png')),
  file_size bigint NOT NULL CHECK (file_size > 0 AND file_size <= 5242880),
  file_data bytea NOT NULL, checksum char(64) NOT NULL, uploaded_by uuid REFERENCES users(id) ON DELETE SET NULL,
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now(), deleted_at timestamptz
)
-- //
CREATE UNIQUE INDEX music_images_one_cover ON music_images (music_id) WHERE kind = 'cover' AND deleted_at IS NULL
-- //
CREATE TABLE music_categories (
  music_id uuid NOT NULL REFERENCES music(id) ON DELETE CASCADE,
  category_id uuid NOT NULL REFERENCES categories(id) ON DELETE CASCADE,
  PRIMARY KEY (music_id, category_id)
)
-- //
CREATE INDEX music_categories_category ON music_categories (category_id)
SQL);
    }

    public function down(): void
    {
        $this->runSql('DROP TABLE IF EXISTS music_categories, music_images, music_documents, lyrics, music CASCADE');
    }
}
