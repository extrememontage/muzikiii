<?php

namespace App\Database\Migrations;

use App\Database\SqlMigration;

class CreateEngagementTables extends SqlMigration
{
    public function up(): void
    {
        $this->runSql(<<<'SQL'
CREATE TABLE favorites (
  user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  music_id uuid NOT NULL REFERENCES music(id) ON DELETE CASCADE,
  created_at timestamptz NOT NULL DEFAULT now(), PRIMARY KEY (user_id, music_id)
)
-- //
CREATE TABLE downloads (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  music_id uuid NOT NULL REFERENCES music(id) ON DELETE CASCADE,
  document_id uuid REFERENCES music_documents(id) ON DELETE SET NULL,
  user_id uuid REFERENCES users(id) ON DELETE SET NULL,
  ip_hash char(64), user_agent varchar(255), created_at timestamptz NOT NULL DEFAULT now()
)
-- //
CREATE INDEX downloads_music_date ON downloads (music_id, created_at DESC)
-- //
CREATE INDEX downloads_date ON downloads (created_at DESC)
SQL);
    }

    public function down(): void
    {
        $this->runSql('DROP TABLE IF EXISTS downloads, favorites CASCADE');
    }
}
