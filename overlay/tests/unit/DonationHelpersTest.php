<?php

use App\Libraries\Payments\DonationService;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class DonationHelpersTest extends CIUnitTestCase
{
    /** @dataProvider phones */
    public function testNormalizePhone(string $input, ?string $expected): void
    {
        $this->assertSame($expected, DonationService::normalizePhone($input));
    }

    public static function phones(): array
    {
        return [
            'local 07' => ['0712345678', '254712345678'], 'local 01' => ['0112345678', '254112345678'], 'spaces' => ['0712 345 678', '254712345678'],
            'plus 254' => ['+254 712 345 678', '254712345678'], 'bare 254' => ['254712345678', '254712345678'], 'no prefix' => ['712345678', '254712345678'],
            'too short' => ['07123', null], 'wrong prefix' => ['254812345678', null], 'letters' => ['abc', null], 'empty' => ['', null],
        ];
    }

    public function testMaskPhoneHidesTheMiddle(): void
    {
        $this->assertSame('25471****678', DonationService::maskPhone('254712345678'));
    }
}
