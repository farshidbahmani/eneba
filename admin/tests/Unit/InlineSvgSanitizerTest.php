<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use Marketplace\Persistence\Cms\InlineSvgSanitizer;
use PHPUnit\Framework\TestCase;

final class InlineSvgSanitizerTest extends TestCase
{
    private InlineSvgSanitizer $sanitizer;

    protected function setUp(): void
    {
        $this->sanitizer = new InlineSvgSanitizer();
    }

    public function testAcceptsSimplePathSvg(): void
    {
        $input = '<svg viewBox="0 0 24 24"><path fill="currentColor" d="M4 4h16v16H4z"/></svg>';
        $out = $this->sanitizer->sanitize($input);
        self::assertNotNull($out);
        self::assertStringContainsString('<svg', $out);
        self::assertStringContainsString('viewBox', $out);
        self::assertStringNotContainsString('<script', strtolower($out));
    }

    public function testStripsScriptTag(): void
    {
        $input = '<svg viewBox="0 0 8 8" onload="alert(1)"><script>alert(1)</script><rect width="8" height="8"/></svg>';
        $out = $this->sanitizer->sanitize($input);
        self::assertNotNull($out);
        self::assertStringNotContainsString('<script', strtolower($out));
        self::assertStringNotContainsString('onload', strtolower($out));
    }

    public function testStripsEventHandlers(): void
    {
        $input = '<svg viewBox="0 0 8 8"><circle cx="4" cy="4" r="3" onclick="evil()"/></svg>';
        $out = $this->sanitizer->sanitize($input);
        self::assertNotNull($out);
        self::assertStringNotContainsString('onclick', strtolower($out));
    }

    public function testRejectsExternalUseHref(): void
    {
        $input = '<svg viewBox="0 0 8 8"><use href="https://evil.example/icon.svg#x"/></svg>';
        $out = $this->sanitizer->sanitize($input);
        self::assertNotNull($out);
        self::assertStringNotContainsString('evil.example', $out);
    }
}