<?php

namespace App\Database\Migrations;

use App\Database\SqlMigration;

class CreateDonationTables extends SqlMigration
{
    public function up(): void
    {
        $this->runSql(<<<'SQL'
CREATE TABLE donations (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  reference varchar(40) NOT NULL UNIQUE,
  user_id uuid REFERENCES users(id) ON DELETE SET NULL,
  donor_name varchar(120), donor_email varchar(190), is_anonymous boolean NOT NULL DEFAULT false,
  amount numeric(12,2) NOT NULL CHECK (amount > 0), currency char(3) NOT NULL DEFAULT 'KES',
  payment_method varchar(30) NOT NULL DEFAULT 'mpesa',
  status varchar(15) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','paid','failed','cancelled')),
  paid_at timestamptz, metadata jsonb NOT NULL DEFAULT '{}',
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()
)
-- //
CREATE INDEX donations_status_date ON donations (status, created_at DESC)
-- //
CREATE TABLE donation_transactions (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  donation_id uuid NOT NULL REFERENCES donations(id) ON DELETE CASCADE,
  provider varchar(20) NOT NULL DEFAULT 'mpesa',
  merchant_request_id varchar(100), checkout_request_id varchar(100), provider_receipt varchar(60),
  phone_masked varchar(20), result_code int, result_desc text,
  status varchar(15) NOT NULL DEFAULT 'initiated' CHECK (status IN ('initiated','success','failed','cancelled','timeout')),
  raw_payload jsonb NOT NULL DEFAULT '{}',
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()
)
-- //
CREATE UNIQUE INDEX donation_tx_checkout ON donation_transactions (checkout_request_id) WHERE checkout_request_id IS NOT NULL
-- //
CREATE UNIQUE INDEX donation_tx_receipt ON donation_transactions (provider_receipt) WHERE provider_receipt IS NOT NULL
SQL);
    }

    public function down(): void
    {
        $this->runSql('DROP TABLE IF EXISTS donation_transactions, donations CASCADE');
    }
}
