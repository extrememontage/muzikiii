<?php

namespace App\Models;

class DonationModel extends BaseUuidModel
{
    protected $table          = 'donations';
    protected $useSoftDeletes = false;
    protected $allowedFields  = ['id', 'reference', 'user_id', 'donor_name', 'donor_email', 'is_anonymous', 'amount', 'currency', 'payment_method', 'status', 'paid_at', 'metadata'];
}
