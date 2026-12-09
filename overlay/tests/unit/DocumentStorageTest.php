<?php

use App\Libraries\DocumentStorage;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class DocumentStorageTest extends CIUnitTestCase
{
    private array $tmp = [];

    protected function tearDown(): void
    {
        foreach ($this->tmp as $f) { @unlink($f); }
        parent::tearDown();
    }

    private function file(string $content): string
    {
        $p = tempnam(sys_get_temp_dir(), 'mz');
        file_put_contents($p, $content);

        return $this->tmp[] = $p;
    }

    public function testAcceptsPlainText(): void
    {
        [$ext, $mime, $size, $sum] = (new DocumentStorage())->inspect($this->file("Hello world\n"), 'notes.TXT');
        $this->assertSame('txt', $ext);
        $this->assertSame('text/plain', $mime);
        $this->assertSame(12, $size);
        $this->assertSame(64, strlen($sum));
    }

    public function testRejectsDisguisedFile(): void
    {
        $this->expectException(RuntimeException::class);
        (new DocumentStorage())->inspect($this->file("<?php echo 'x';"), 'evil.pdf');
    }

    public function testRejectsUnknownExtension(): void
    {
        $this->expectException(RuntimeException::class);
        (new DocumentStorage())->inspect($this->file('x'), 'script.php');
    }

    public function testRejectsEmptyFile(): void
    {
        $this->expectException(RuntimeException::class);
        (new DocumentStorage())->inspect($this->file(''), 'empty.txt');
    }

    public function testImageOnlyFilterRejectsDocuments(): void
    {
        $this->expectException(RuntimeException::class);
        (new DocumentStorage())->inspect($this->file('hello'), 'a.txt', ['jpg', 'png']);
    }
}
