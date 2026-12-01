<?php

namespace App\Database\Migrations;

use App\Database\SqlMigration;

class CreateCatalogTables extends SqlMigration
{
    public function up(): void
    {
        $this->runSql(<<<'SQL'
CREATE TABLE categories (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  name varchar(100) NOT NULL, slug varchar(120) NOT NULL UNIQUE, description text,
  image_data bytea, image_mime varchar(100), is_active boolean NOT NULL DEFAULT true, sort_order int NOT NULL DEFAULT 0,
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now(), deleted_at timestamptz
)
-- //
CREATE TABLE genres (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  name varchar(100) NOT NULL, slug varchar(120) NOT NULL UNIQUE, description text, is_active boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now(), deleted_at timestamptz
)
-- //
CREATE TABLE artists (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  name varchar(150) NOT NULL, slug varchar(170) NOT NULL UNIQUE, bio text, metadata jsonb NOT NULL DEFAULT '{}',
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now(), deleted_at timestamptz
)
-- //
CREATE TABLE composers (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  name varchar(150) NOT NULL, slug varchar(170) NOT NULL UNIQUE, bio text, metadata jsonb NOT NULL DEFAULT '{}',
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now(), deleted_at timestamptz
)
-- //
CREATE INDEX artists_name_trgm ON artists USING gin (name gin_trgm_ops)
-- //
CREATE INDEX composers_name_trgm ON composers USING gin (name gin_trgm_ops)
SQL);
    }

    public function down(): void
    {
        $this->runSql('DROP TABLE IF EXISTS composers, artists, genres, categories CASCADE');
    }
}
