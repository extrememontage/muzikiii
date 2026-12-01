<?php

namespace App\Database\Migrations;

use App\Database\SqlMigration;

class CreateSystemTables extends SqlMigration
{
    public function up(): void
    {
        $this->runSql(<<<'SQL'
CREATE TABLE upload_submissions (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  music_id uuid NOT NULL REFERENCES music(id) ON DELETE CASCADE,
  submitted_by uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  status varchar(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','approved','rejected','changes_requested')),
  authorization_confirmed boolean NOT NULL CHECK (authorization_confirmed),
  reviewed_by uuid REFERENCES users(id) ON DELETE SET NULL, review_notes text, reviewed_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()
)
-- //
CREATE INDEX submissions_status ON upload_submissions (status, created_at DESC)
-- //
CREATE TABLE activity_logs (
  id bigserial PRIMARY KEY, user_id uuid REFERENCES users(id) ON DELETE SET NULL,
  action varchar(80) NOT NULL, entity_type varchar(50), entity_id uuid,
  ip_address varchar(45), metadata jsonb NOT NULL DEFAULT '{}', created_at timestamptz NOT NULL DEFAULT now()
)
-- //
CREATE INDEX activity_logs_user ON activity_logs (user_id, created_at DESC)
-- //
CREATE INDEX activity_logs_action ON activity_logs (action, created_at DESC)
-- //
CREATE TABLE website_settings (
  key varchar(100) PRIMARY KEY, value jsonb NOT NULL DEFAULT '{}', updated_at timestamptz NOT NULL DEFAULT now()
)
-- //
CREATE OR REPLACE FUNCTION set_updated_at() RETURNS trigger AS $f$
BEGIN NEW.updated_at = now(); RETURN NEW; END; $f$ LANGUAGE plpgsql
-- //
DO $do$
DECLARE t text;
BEGIN
  FOR t IN SELECT table_name FROM information_schema.columns
           WHERE table_schema = 'public' AND column_name = 'updated_at' AND table_name <> 'ci_sessions'
  LOOP
    EXECUTE format('CREATE TRIGGER trg_%1$s_updated BEFORE UPDATE ON %1$I FOR EACH ROW EXECUTE FUNCTION set_updated_at()', t);
  END LOOP;
END $do$
SQL);
    }

    public function down(): void
    {
        $this->runSql('DROP TABLE IF EXISTS website_settings, activity_logs, upload_submissions CASCADE');
        $this->runSql('DROP FUNCTION IF EXISTS set_updated_at() CASCADE');
    }
}
