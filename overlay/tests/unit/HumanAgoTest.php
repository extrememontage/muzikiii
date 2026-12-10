<?php

use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class HumanAgoTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper('admin');
    }

    public function testRecentTimeIsShownInMinutes(): void
    {
        $this->assertStringContainsString('min', human_ago(date('Y-m-d H:i:s', time() - 300)));
    }

    public function testOffsetSuffixIsIgnored(): void
    {
        $plain = human_ago(date('Y-m-d H:i:s', time() - 300));
        $this->assertSame($plain, human_ago(date('Y-m-d H:i:s', time() - 300) . '+00'));
    }
}
