<?php

namespace App\Libraries\Payments;

use DateTime;
use DateTimeZone;
use RuntimeException;

/** Safaricom Daraja: M-Pesa Express (STK Push). Configure with mpesa.* values in .env. */
class MpesaProvider implements PaymentProvider
{
    /** @param array<string,string> $override values used instead of .env (the admin test uses what is typed on the form) */
    public function __construct(private array $override = [])
    {
    }

    private function cfg(string $key, string $default = ''): string
    {
        return (string) ($this->override[$key] ?? env('mpesa.' . $key, $default));
    }

    public function name(): string { return 'mpesa'; }

    public function configured(): bool
    {
        foreach (['consumerKey', 'consumerSecret', 'shortcode', 'passkey'] as $k) {
            if (trim($this->cfg($k)) === '') {
                return false;
            }
        }

        return strlen($this->cfg('callbackSecret')) >= 24;
    }

    private function base(): string
    {
        // Tests may point the provider at a local stand-in for Daraja (set only in .env, accepted for localhost only).
        $local = $this->cfg('baseUrl');
        if ($local !== '' && preg_match('#^http://(127\.0\.0\.1|localhost)(:\d+)?$#', $local)) {
            return $local;
        }

        return $this->cfg('env', 'sandbox') === 'production' ? 'https://api.safaricom.co.ke' : 'https://sandbox.safaricom.co.ke';
    }

    /** Public URL Safaricom posts the result to. The secret segment keeps strangers from calling it. */
    public function callbackUrl(): string
    {
        $root = rtrim($this->cfg('callbackUrl') ?: base_url(), '/');

        return $root . '/donations/callback/' . $this->cfg('callbackSecret');
    }

    public function initiate(string $reference, int $amount, string $phone, string $description): array
    {
        $ts   = (new DateTime('now', new DateTimeZone('Africa/Nairobi')))->format('YmdHis');
        $code = $this->cfg('shortcode');
        [$status, $data] = $this->call('POST', '/mpesa/stkpush/v1/processrequest', [
            'BusinessShortCode' => $code,
            'Password'          => base64_encode($code . $this->cfg('passkey') . $ts),
            'Timestamp'         => $ts,
            'TransactionType'   => $this->cfg('transactionType', 'CustomerPayBillOnline'),
            'Amount'            => $amount,
            'PartyA'            => $phone,
            'PartyB'            => $this->cfg('partyB') ?: $code,
            'PhoneNumber'       => $phone,
            'CallBackURL'       => $this->callbackUrl(),
            'AccountReference'  => substr($reference, 0, 12),
            'TransactionDesc'   => substr($description, 0, 13),
        ]);
        if (($data['ResponseCode'] ?? null) !== '0' || empty($data['CheckoutRequestID'])) {
            $detail = ['http' => $status, 'code' => (string) ($data['errorCode'] ?? $data['ResponseCode'] ?? ''), 'message' => (string) ($data['errorMessage'] ?? $data['ResponseDescription'] ?? $data['CustomerMessage'] ?? 'No message returned')];
            log_message('error', 'M-Pesa STK push rejected (HTTP ' . $status . '): ' . json_encode($data));
            throw new MpesaException('We could not start the M-Pesa payment. Please check the phone number and try again.', $detail);
        }

        return ['merchant_request_id' => $data['MerchantRequestID'] ?? null, 'checkout_request_id' => $data['CheckoutRequestID'], 'raw' => $data];
    }

    public function query(string $checkoutRequestId): array
    {
        $ts   = (new DateTime('now', new DateTimeZone('Africa/Nairobi')))->format('YmdHis');
        $code = $this->cfg('shortcode');
        [, $data] = $this->call('POST', '/mpesa/stkpushquery/v1/query', [
            'BusinessShortCode' => $code, 'Password' => base64_encode($code . $this->cfg('passkey') . $ts), 'Timestamp' => $ts, 'CheckoutRequestID' => $checkoutRequestId,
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
        $token  = $this->token(); // fetched outside the try so a key problem is reported as one, not as a network failure
        try {
            $res = $client->request($method, $path, ['headers' => ['Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json'], 'json' => $json]);
        } catch (\Throwable $e) {
            log_message('error', 'M-Pesa request failed: ' . $e->getMessage());
            throw new MpesaException('The payment service is not reachable right now. Please try again shortly.', ['http' => 0, 'code' => 'network', 'message' => mb_substr($e->getMessage(), 0, 200)]);
        }

        return [$res->getStatusCode(), json_decode((string) $res->getBody(), true) ?: []];
    }

    private function token(): string
    {
        $ck     = 'mpesa_access_token_' . substr(sha1($this->base() . $this->cfg('consumerKey')), 0, 12);
        $cached = cache($ck);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }
        $client = \Config\Services::curlrequest(['baseURI' => $this->base(), 'timeout' => 20, 'http_errors' => false]);
        try {
            $res  = $client->request('GET', '/oauth/v1/generate?grant_type=client_credentials', ['auth' => [$this->cfg('consumerKey'), $this->cfg('consumerSecret')]]);
            $data = json_decode((string) $res->getBody(), true) ?: [];
        } catch (\Throwable $e) {
            log_message('error', 'M-Pesa token request failed: ' . $e->getMessage());
            throw new MpesaException('The payment service is not reachable right now. Please try again shortly.', ['http' => 0, 'code' => 'network', 'message' => mb_substr($e->getMessage(), 0, 200)]);
        }
        if (empty($data['access_token'])) {
            log_message('error', 'M-Pesa token missing: ' . json_encode($data));
            throw new MpesaException('The payment service is not configured correctly. Please contact the site owner.', ['http' => $res->getStatusCode(), 'code' => 'token', 'message' => 'Safaricom did not give an access token. The consumer key or secret is wrong, or does not belong to this environment (sandbox keys do not work on production, and the other way round).']);
        }
        cache()->save($ck, $data['access_token'], max(60, (int) ($data['expires_in'] ?? 3599) - 120));

        return $data['access_token'];
    }

    /**
     * Plain-language warnings about a configuration. Nothing here calls Safaricom.
     *
     * @param array<string,string> $c keys: env, shortcode, transactionType, partyB, callbackUrl, passkey, consumerKey, consumerSecret
     * @return list<string>
     */
    public static function advice(array $c, ?string $siteUrl = null): array
    {
        $w   = [];
        $env = (string) ($c['env'] ?? 'sandbox');
        if ($env !== 'production') {
            $w[] = 'The environment is Sandbox. Sandbox never sends a prompt to a real phone, so real donors will not receive anything. Switch to Production with your live Daraja app keys to receive real prompts.';
        }
        if ((string) ($c['transactionType'] ?? '') === 'CustomerBuyGoodsOnline' && trim((string) ($c['partyB'] ?? '')) === '') {
            $w[] = 'Transaction type is Till (Buy Goods) but no Till number is set. Enter the Till number as "PartyB"; the shortcode field must then hold the Head Office / store number the Till belongs to.';
        }
        if ((string) ($c['transactionType'] ?? '') === 'CustomerPayBillOnline' && trim((string) ($c['partyB'] ?? '')) !== '' && trim((string) $c['partyB']) !== trim((string) ($c['shortcode'] ?? ''))) {
            $w[] = 'Transaction type is Paybill but PartyB differs from the shortcode. For a Paybill they must be the same number, so clear the Till field.';
        }
        $cb = trim((string) ($c['callbackUrl'] ?? '')) ?: (string) $siteUrl;
        $host = strtolower((string) parse_url($cb, PHP_URL_HOST));
        if ($cb !== '' && ($host === 'localhost' || $host === '127.0.0.1' || str_ends_with($host, '.local') || ! str_starts_with($cb, 'https://'))) {
            $w[] = 'The callback address (' . $cb . ') is not a public https address. The prompt can still be sent, but Safaricom cannot report the result to your site, and production may reject it. Set a public https "callback base address" (a tunnel such as ngrok works for testing). Without a callback the donate page falls back to asking Safaricom for the result.';
        }
        if (trim((string) ($c['passkey'] ?? '')) === '') {
            $w[] = 'The passkey is empty. Use the Lipa na M-Pesa Online passkey from your Daraja app (for Production, the one Safaricom emailed when your shortcode was approved for STK Push).';
        }

        return $w;
    }

    /** Short explanations of the Daraja errors people hit most. */
    public static function explain(array $detail): string
    {
        $m = strtolower((string) ($detail['message'] ?? ''));
        $c = (string) ($detail['code'] ?? '');

        return match (true) {
            $c === 'network' => 'The server could not reach Safaricom. Check that outbound HTTPS to api.safaricom.co.ke is allowed by the host or firewall, and that DNS works.',
            $c === 'token' || str_contains($m, 'access token') || $c === '404.001.03' => 'Safaricom did not accept the consumer key and secret. Check them, and that the Environment matches the app they came from.',
            str_contains($m, 'callbackurl') || str_contains($m, 'callback') => 'Safaricom rejected the callback address. It must be a public https address (not localhost) and must not contain words such as mpesa or safaricom.',
            str_contains($m, 'phonenumber') || str_contains($m, 'invalid phone') => 'Safaricom rejected the phone number. Use a Safaricom number as 07XXXXXXXX, 01XXXXXXXX or 2547XXXXXXXX.',
            str_contains($m, 'shortcode') || str_contains($m, 'businessshortcode') || str_contains($m, 'partyb') || str_contains($m, 'invalid initiator') => 'Safaricom does not recognise the shortcode or Till for this app. For a Till, use the Head Office number as shortcode and the Till as PartyB, with type Till (Buy Goods).',
            str_contains($m, 'password') || str_contains($m, 'passkey') => 'The passkey does not match the shortcode. Use the passkey issued for this exact shortcode and environment.',
            str_contains($m, 'transactiontype') => 'The transaction type does not suit this shortcode. Use Paybill for a Paybill number and Till (Buy Goods) for a Till.',
            str_contains($m, 'quota') || $c === '429' || str_contains($m, 'spike') => 'Too many requests. Wait a minute and try again.',
            default => 'Safaricom refused the request. The text above is exactly what it said; search for that error code in the Daraja documentation.',
        };
    }
}
