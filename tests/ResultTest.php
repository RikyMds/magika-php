<?php

declare(strict_types=1);

namespace RikyMds\Magika\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use RikyMds\Magika\Result;

final class ResultTest extends \PHPUnit\Framework\TestCase
{
    private static function make(string $label, array $extensions, float $score = 0.9): Result
    {
        return Result::fromArray('/tmp/x', [
            'label' => $label,
            'mime_type' => 'x/y',
            'description' => 'd',
            'group' => 'g',
            'extensions' => $extensions,
            'is_text' => false,
            'score' => $score,
        ]);
    }

    public static function matchCases(): iterable
    {
        yield 'match' => ['pdf', ['pdf'], 'pdf', true];
        yield 'case and dot are ignored' => ['pdf', ['pdf'], '.PDF', true];
        yield 'one of several' => ['jpeg', ['jpg', 'jpeg'], 'jpeg', true];
        yield 'mismatch' => ['png', ['png'], 'pdf', false];
        yield 'no extension' => ['png', ['png'], '', null];
        yield 'unknown content' => ['unknown', [], 'pdf', null];
        yield 'label without extensions' => ['directory', [], 'pdf', null];
        yield 'generic text, match' => ['txt', ['txt'], 'txt', true];
        yield 'generic text, other extension is not a mismatch' => ['txt', ['txt'], 'log', null];
    }

    #[DataProvider('matchCases')]
    public function testExtensionMatches(string $label, array $extensions, string $ext, ?bool $expected): void
    {
        self::assertSame($expected, self::make($label, $extensions)->extensionMatches($ext));
    }

    public function testFileNameMatches(): void
    {
        $png = self::make('png', ['png']);
        self::assertFalse($png->fileNameMatches('invoice.final.pdf'));
        self::assertTrue($png->fileNameMatches('C:\\Users\\me\\photo.PNG'));
        self::assertNull($png->fileNameMatches('README'));
        self::assertNull($png->fileNameMatches('.htaccess'));
    }

    public function testFields(): void
    {
        $r = Result::fromArray('/tmp/a', [
            'label' => 'pdf',
            'mime_type' => 'application/pdf',
            'description' => 'PDF document',
            'group' => 'document',
            'extensions' => ['PDF', '.pdf'],
            'is_text' => false,
            'score' => 0.987,
        ]);
        self::assertTrue($r->isOk());
        self::assertTrue($r->isKnown());
        self::assertSame(['pdf', 'pdf'], $r->extensions);
        self::assertSame(99, $r->confidence());
        self::assertSame('application/pdf', $r->toArray()['mime_type']);
    }

    public function testErrors(): void
    {
        $r = Result::fromArray('/tmp/missing', ['error' => 'file_not_found_error']);
        self::assertFalse($r->isOk());
        self::assertFalse($r->isKnown());
        self::assertSame('file_not_found_error', $r->error);
        self::assertNull($r->extensionMatches('pdf'));

        self::assertSame('invalid_result', Result::fromArray('/tmp/x', ['score' => 1])->error);
    }

    public function testUnknownIsOkButNotKnown(): void
    {
        $r = self::make('unknown', []);
        self::assertTrue($r->isOk());
        self::assertFalse($r->isKnown());
    }
}
