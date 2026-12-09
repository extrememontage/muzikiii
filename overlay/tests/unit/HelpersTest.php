<?php

use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class HelpersTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper(['ui', 'uuid']);
    }

    public function testPageBodyIsEscaped(): void
    {
        $html = render_page_body("## Heading <b>\n\nHello <script>alert(1)</script>\nsecond line\n\nNext");
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('<h2', $html);
        $this->assertSame(2, substr_count($html, '<p>'));
        $this->assertStringContainsString('<br', $html);
    }

    public function testHumanSize(): void
    {
        $this->assertSame('1 KB', human_size(10));
        $this->assertSame('2 KB', human_size(2048));
        $this->assertSame('1.5 MB', human_size(1572864));
    }

    public function testPgBoolAcceptsBothDatabases(): void
    {
        foreach ([true, 't', 'true', '1', 1] as $v) { $this->assertTrue(pg_bool($v)); }
        foreach ([false, 'f', '0', 0, null, ''] as $v) { $this->assertFalse(pg_bool($v)); }
    }

    public function testUuidV4Format(): void
    {
        $a = uuid_v4();
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $a);
        $this->assertNotSame($a, uuid_v4());
    }

    public function testCategoryStyleHasFallback(): void
    {
        $this->assertCount(2, category_style('Gospel'));
        $this->assertCount(2, category_style('Something else'));
    }
}
