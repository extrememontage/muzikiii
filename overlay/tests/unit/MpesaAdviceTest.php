<?php

use App\Libraries\Payments\MpesaProvider;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class MpesaAdviceTest extends CIUnitTestCase
{
    private function cfg(array $o = []): array
    {
        return $o + ['env' => 'production', 'shortcode' => '174379', 'transactionType' => 'CustomerPayBillOnline', 'partyB' => '', 'callbackUrl' => 'https://example.org', 'passkey' => 'abc'];
    }

    public function testCleanProductionConfigHasNoWarnings(): void
    {
        $this->assertSame([], MpesaProvider::advice($this->cfg()));
    }

    public function testSandboxIsFlaggedBecauseItNeverPromptsRealPhones(): void
    {
        $this->assertStringContainsString('Sandbox never sends a prompt', implode(' ', MpesaProvider::advice($this->cfg(['env' => 'sandbox']))));
    }

    public function testTillWithoutPartyBIsFlagged(): void
    {
        $this->assertStringContainsString('no Till number', implode(' ', MpesaProvider::advice($this->cfg(['transactionType' => 'CustomerBuyGoodsOnline']))));
    }

    public function testPaybillWithADifferentPartyBIsFlagged(): void
    {
        $this->assertStringContainsString('Paybill but PartyB differs', implode(' ', MpesaProvider::advice($this->cfg(['partyB' => '999999']))));
    }

    public function testLocalAndNonHttpsCallbacksAreFlagged(): void
    {
        $this->assertStringContainsString('not a public https', implode(' ', MpesaProvider::advice($this->cfg(['callbackUrl' => '']), 'http://localhost:8080/index.php')));
        $this->assertStringContainsString('not a public https', implode(' ', MpesaProvider::advice($this->cfg(['callbackUrl' => 'http://example.org']))));
    }

    public function testEmptyPasskeyIsFlagged(): void
    {
        $this->assertStringContainsString('passkey is empty', implode(' ', MpesaProvider::advice($this->cfg(['passkey' => '']))));
    }

    public function testExplainRecognisesCommonDarajaErrors(): void
    {
        $this->assertStringContainsString('callback address', MpesaProvider::explain(['message' => 'Bad Request - Invalid CallBackURL']));
        $this->assertStringContainsString('phone number', MpesaProvider::explain(['message' => 'Bad Request - Invalid PhoneNumber']));
        $this->assertStringContainsString('could not reach Safaricom', MpesaProvider::explain(['code' => 'network']));
        $this->assertStringContainsString('consumer key and secret', MpesaProvider::explain(['code' => 'token']));
    }

    public function testConfiguredUsesTheValuesItIsGivenNotJustTheEnvFile(): void
    {
        $full = ['consumerKey' => 'k', 'consumerSecret' => 's', 'shortcode' => '174379', 'passkey' => 'p', 'callbackSecret' => str_repeat('a', 24)];
        $this->assertTrue((new MpesaProvider($full))->configured());
        $this->assertFalse((new MpesaProvider(['passkey' => ''] + $full))->configured());
        $this->assertStringEndsWith('/donations/callback/' . str_repeat('a', 24), (new MpesaProvider($full + ['callbackUrl' => 'https://pay.example.org/']))->callbackUrl());
        $this->assertStringStartsWith('https://pay.example.org/', (new MpesaProvider($full + ['callbackUrl' => 'https://pay.example.org/']))->callbackUrl());
    }
}
