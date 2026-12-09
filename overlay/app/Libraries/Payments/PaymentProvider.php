<?php

namespace App\Libraries\Payments;

/** Contract every payment provider implements, so more providers can be added later. */
interface PaymentProvider
{
    public function name(): string;

    /** True when all credentials needed to take payments are present. */
    public function configured(): bool;

    /**
     * Starts a payment request on the customer's phone.
     *
     * @return array{merchant_request_id: ?string, checkout_request_id: string, raw: array}
     *
     * @throws \RuntimeException with a message that is safe to show to the donor
     */
    public function initiate(string $reference, int $amount, string $phone, string $description): array;

    /**
     * Asks the provider for the final state of a request (server to server).
     *
     * @return array{state: string, code: ?int, desc: ?string} state is pending, success, failed or cancelled
     */
    public function query(string $checkoutRequestId): array;
}
