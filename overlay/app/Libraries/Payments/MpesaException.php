<?php

namespace App\Libraries\Payments;

use RuntimeException;

/** A failed Daraja call. The message is safe to show visitors; `detail` holds what Safaricom actually said (for admins and logs). */
class MpesaException extends RuntimeException
{
    public function __construct(string $message, public array $detail = [])
    {
        parent::__construct($message);
    }
}
