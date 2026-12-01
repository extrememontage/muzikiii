<?php

namespace App\Database\Migrations;

use App\Database\SqlMigration;

class CreatePagesTable extends SqlMigration
{
    public function up(): void
    {
        $this->runSql(<<<'SQL'
CREATE TABLE pages (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  slug varchar(120) NOT NULL UNIQUE CHECK (slug ~ '^[a-z0-9-]+$'),
  title varchar(200) NOT NULL, body text NOT NULL DEFAULT '', is_published boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now(), deleted_at timestamptz
)
-- //
CREATE TRIGGER trg_pages_updated BEFORE UPDATE ON pages FOR EACH ROW EXECUTE FUNCTION set_updated_at()
SQL);
    }

    public function down(): void
    {
        $this->runSql('DROP TABLE IF EXISTS pages CASCADE');
    }
}
