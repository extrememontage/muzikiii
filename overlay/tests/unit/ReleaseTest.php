<?php

use App\Libraries\Release;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class ReleaseTest extends CIUnitTestCase
{
    private string $root;
    private string $writable;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root     = sys_get_temp_dir() . '/rel_' . bin2hex(random_bytes(4));
        $this->writable = $this->root . '/writable';
        mkdir($this->writable, 0777, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->writable . '/*') ?: [] as $f) { @unlink($f); }
        @unlink($this->root . '/RELEASE');
        @rmdir($this->writable);
        @rmdir($this->root);
        parent::tearDown();
    }

    public function testDevelopmentCheckoutNeverTriggers(): void
    {
        $r = new Release($this->root, $this->writable);
        $this->assertNull($r->id());
        $this->assertFalse($r->pending());
    }

    public function testNewReleaseIsPendingUntilMarkedDeployed(): void
    {
        file_put_contents($this->root . '/RELEASE', "abc123\n2026-12-09T10:00:00Z\n");
        $r = new Release($this->root, $this->writable);
        $this->assertSame('abc123', $r->id());
        $this->assertTrue($r->pending());
        $r->markDeployed();
        $this->assertFalse($r->pending());
        file_put_contents($this->root . '/RELEASE', "def456\n");
        $this->assertTrue($r->pending());
    }

    public function testBadReleaseIdIsIgnored(): void
    {
        file_put_contents($this->root . '/RELEASE', "../../etc/passwd\n");
        $this->assertNull((new Release($this->root, $this->writable))->id());
    }

    public function testFailedAttemptsAreThrottled(): void
    {
        $r = new Release($this->root, $this->writable);
        $this->assertFalse($r->throttled());
        $r->touchAttempt();
        $this->assertTrue($r->throttled(300));
        touch($this->writable . '/deploy-attempt', time() - 400);
        clearstatcache();
        $this->assertFalse($r->throttled(300));
    }
}
