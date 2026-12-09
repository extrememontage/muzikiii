<?php

use App\Libraries\EnvFile;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class EnvFileTest extends CIUnitTestCase
{
    private string $path;

    protected function setUp(): void
    {
        parent::setUp();
        $this->path = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($this->path, "# comment line\nCI_ENVIRONMENT = development\nemail.fromEmail = old@example.org\n# email.SMTPHost = commented\n\nkeep.me = yes\n");
    }

    protected function tearDown(): void
    {
        @unlink($this->path);
        foreach (glob(WRITEPATH . 'backups/env-*.bak') ?: [] as $f) { @unlink($f); }
        parent::tearDown();
    }

    public function testGetReadsActiveKeysOnly(): void
    {
        $env = new EnvFile($this->path);
        $this->assertSame('old@example.org', $env->get('email.fromEmail'));
        $this->assertNull($env->get('email.SMTPHost'));      // only present as a comment
        $this->assertNull($env->get('missing.key'));
    }

    public function testUpdateReplacesAppendsAndKeepsEverythingElse(): void
    {
        $env = new EnvFile($this->path);
        $changed = $env->update(['email.fromEmail' => 'new@example.org', 'email.SMTPHost' => 'smtp.example.org']);
        $this->assertSame(['email.fromEmail', 'email.SMTPHost'], $changed);
        $text = file_get_contents($this->path);
        $this->assertStringContainsString('# comment line', $text);
        $this->assertStringContainsString('keep.me = yes', $text);
        $this->assertStringContainsString('# email.SMTPHost = commented', $text);
        $this->assertSame('new@example.org', $env->get('email.fromEmail'));
        $this->assertSame('smtp.example.org', $env->get('email.SMTPHost'));
        $this->assertSame(1, substr_count($text, 'email.fromEmail ='));
    }

    /** @dataProvider awkwardValues */
    public function testValuesRoundTripExactly(string $value): void
    {
        $env = new EnvFile($this->path);
        $env->update(['secret.value' => $value]);
        $this->assertSame($value, $env->get('secret.value'));
    }

    public static function awkwardValues(): array
    {
        return [['simple'], ['with space'], ['has#hash and "quotes"'], ["it's"], ['back\\slash'], ['$dollar $5'], ['trailing '], ['=equals=']];
    }

    public function testUnchangedValueIsNotReportedAsChanged(): void
    {
        $this->assertSame([], (new EnvFile($this->path))->update(['keep.me' => 'yes']));
    }

    public function testRefusesValuesThatCannotBeStoredSafely(): void
    {
        $env = new EnvFile($this->path);
        foreach (["line1\nline2", 'pa${ss}word', "nul\0byte"] as $bad) {
            try {
                $env->update(['x.y' => $bad]);
                $this->fail('Expected an InvalidArgumentException');
            } catch (InvalidArgumentException $e) {
                $this->assertTrue(true);
            }
        }
        $this->assertNull($env->get('x.y'));
    }

    public function testRevertRestoresTheStateBeforeTheLastChange(): void
    {
        $env = new EnvFile($this->path);
        $env->update(['email.fromEmail' => 'two@example.org']);
        $env->update(['email.fromEmail' => 'three@example.org']);
        $this->assertSame('three@example.org', $env->get('email.fromEmail'));
        $this->assertTrue($env->revert());
        $this->assertSame('two@example.org', $env->get('email.fromEmail'));
    }

    public function testRevertWithoutBackupsFails(): void
    {
        $this->assertFalse((new EnvFile($this->path))->revert());
    }
}
