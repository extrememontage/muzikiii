<?php

namespace App\Database\Migrations;

use App\Database\SqlMigration;

class CreateAuthTables extends SqlMigration
{
    public function up(): void
    {
        $this->runSql(<<<'SQL'
CREATE TABLE roles (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  name varchar(60) NOT NULL, slug varchar(60) NOT NULL UNIQUE, description text,
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()
)
-- //
CREATE TABLE permissions (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  name varchar(100) NOT NULL, slug varchar(100) NOT NULL UNIQUE, description text,
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()
)
-- //
CREATE TABLE role_permissions (
  role_id uuid NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
  permission_id uuid NOT NULL REFERENCES permissions(id) ON DELETE CASCADE,
  PRIMARY KEY (role_id, permission_id)
)
-- //
CREATE TABLE users (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  name varchar(120) NOT NULL, email varchar(190) NOT NULL, password_hash varchar(255) NOT NULL,
  bio text, status varchar(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active','suspended','pending')),
  email_verified_at timestamptz, last_login_at timestamptz, metadata jsonb NOT NULL DEFAULT '{}',
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now(), deleted_at timestamptz
)
-- //
CREATE UNIQUE INDEX users_email_unique ON users (lower(email)) WHERE deleted_at IS NULL
-- //
CREATE TABLE user_roles (
  user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  role_id uuid NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
  PRIMARY KEY (user_id, role_id)
)
-- //
CREATE TABLE password_resets (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  token_hash char(64) NOT NULL UNIQUE, expires_at timestamptz NOT NULL, used_at timestamptz,
  ip_address varchar(45), created_at timestamptz NOT NULL DEFAULT now()
)
-- //
CREATE TABLE email_verifications (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  token_hash char(64) NOT NULL UNIQUE, expires_at timestamptz NOT NULL, used_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now()
)
-- //
CREATE INDEX password_resets_user ON password_resets (user_id)
-- //
CREATE INDEX email_verifications_user ON email_verifications (user_id)
-- //
CREATE TABLE ci_sessions (
  id varchar(128) NOT NULL, ip_address varchar(45) NOT NULL,
  timestamp timestamptz NOT NULL DEFAULT now(), data bytea NOT NULL,
  PRIMARY KEY (id, ip_address)
)
-- //
CREATE INDEX ci_sessions_timestamp ON ci_sessions (timestamp)
SQL);
    }

    public function down(): void
    {
        $this->runSql('DROP TABLE IF EXISTS ci_sessions, email_verifications, password_resets, user_roles, users, role_permissions, permissions, roles CASCADE');
    }
}
