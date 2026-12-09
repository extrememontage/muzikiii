<?php

namespace App\Libraries\Payments;

use DateTime;
use DateTimeZone;
use RuntimeException;

/** Safaricom Daraja: M-Pesa Express (STK Push). Configure with mpesa.* values in .env. */
class MpesaProvider implements PaymentProvider
{
    public function name(): string { return 'mpesa'; }

    public function configured(): bool
    {
        foreach (['consumerKey', 'consumerSecret', 'shortcode', 'passkey'] as $k) {
            if (trim((string) env("mpesa.$k", '')) === '') {
                return false;
            }
        }

        return strlen((string) env('mpesa.callbackSecret', '')) >= 24;
    }

    private function base(): string
    {
        return env('mpesa.env', 'sandbox') === 'production' ? 'https://api.safaricom.co.ke' : 'https://sandbox.safaricom.co.ke';
    }

    /** Public URL Safaricom posts the result to. The secret segment keeps strangers from calling it. */
    public function callbackUrl(): string
    {
        $root = rtrim((string) (env('mpesa.callbackUrl') ?: base_url()), '/');

        return $root . '/donations/callback/' . env('mpesa.callbackSecret');
    }

    public function initiate(string $reference, int $amount, string $phone, string $description): array
    {
        $ts   = (new DateTime('now', new DateTimeZone('Africa/Nairobi')))->format('YmdHis');
        $code = (string) env('mpesa.shortcode');
        [$status, $data] = $this->call('POST', '/mpesa/stkpush/v1/processrequest', [
            'BusinessShortCode' => $code,
            'Password'          => base64_encode($code . env('mpesa.passkey') . $ts),
            'Timestamp'         => $ts,
            'TransactionType'   => env('mpesa.transactionType', 'CustomerPayBillOnline'),
            'Amount'            => $amount,
            'PartyA'            => $phone,
            'PartyB'            => env('mpesa.partyB') ?: $code,
            'PhoneNumber'       => $phone,
            'CallBackURL'       => $this->callbackUrl(),
            'AccountReference'  => substr($reference, 0, 12),
            'TransactionDesc'   => substr($description, 0, 13),
        ]);
        if (($data['ResponseCode'] ?? null) !== '0' || empty($data['CheckoutRequestID'])) {
            log_message('error', 'M-Pesa STK push rejected (HTTP ' . $status . '): ' . json_encode($data));
            throw new RuntimeException('We could not start the M-Pesa payment. Please check the phone number and try again.');
        }

        return ['merchant_request_id' => $data['MerchantRequestID'] ?? null, 'checkout_request_id' => $data['CheckoutRequestID'], 'raw' => $data];
    }

    public function query(string $checkoutRequestId): array
    {
        $ts   = (new DateTime('now', new DateTimeZone('Africa/Nairobi')))->format('YmdHis');
        $code = (string) env('mpesa.shortcode');
        [, $data] = $this->call('POST', '/mpesa/stkpushquery/v1/query', [
            'BusinessShortCode' => $code, 'Password' => base64_encode($code . env('mpesa.passkey') . $ts), 'Timestamp' => $ts, 'CheckoutRequestID' => $checkoutRequestId,
        ]);
        if (! isset($data['ResultCode'])) {
            return ['state' => 'pending', 'code' => null, 'desc' => $data['errorMessage'] ?? ($data['ResponseDescription'] ?? null)];
        }
        $rc = (int) $data['ResultCode'];

        return ['state' => $rc === 0 ? 'success' : ($rc === 1032 ? 'cancelled' : 'failed'), 'code' => $rc, 'desc' => $data['ResultDesc'] ?? null];
    }

    /** @return array{0:int,1:array} HTTP status and decoded JSON */
    private function call(string $method, string $path, array $json): array
    {
        $client = \Config\Services::curlrequest(['baseURI' => $this->base(), 'timeout' => 25, 'http_errors' => false]);
        try {
            $res = $client->request($method, $path, ['headers' => ['Authorization' => 'Bearer ' . $this->token(), 'Content-Type' => 'application/json'], 'json' => $json]);
        } catch (\Throwable $e) {
            log_message('error', 'M-Pesa request failed: ' . $e->getMessage());
            throw new RuntimeException('The payment service is not reachable right now. Please try again shortly.');
        }

        return [$res->getStatusCode(), json_decode((string) $res->getBody(), true) ?: []];
    }

    private function token(): string
    {
        $cached = cache('mpesa_access_token');
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }
        $client = \Config\Services::curlrequest(['baseURI' => $this->base(), 'timeout' => 20, 'http_errors' => false]);
        try {
            $res  = $client->request('GET', '/oauth/v1/generate?grant_type=client_credentials', ['auth' => [(string) env('mpesa.consumerKey'), (string) env('mpesa.consumerSecret')]]);
            $data = json_decode((string) $res->getBody(), true) ?: [];
        } catch (\Throwable $e) {
            log_message('error', 'M-Pesa token request failed: ' . $e->getMessage());
            throw new RuntimeException('The payment service is not reachable right now. Please try again shortly.');
        }
        if (empty($data['access_token'])) {
            log_message('error', 'M-Pesa token missing: ' . json_encode($data));
            throw new RuntimeException('The payment service is not configured correctly. Please contact the site owner.');
        }
        cache()->save('mpesa_access_token', $data['access_token'], max(60, (int) ($data['expires_in'] ?? 3599) - 120));

        return $data['access_token'];
    }
}
