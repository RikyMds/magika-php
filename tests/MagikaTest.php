<?php

declare(strict_types=1);

namespace RikyMds\Magika\Tests;

use RikyMds\Magika\Magika;
use RikyMds\Magika\MagikaException;

final class MagikaTest extends TestCase
{
    public function testIdentifiesSeveralFilesInOneRun(): void
    {
        $png = $this->file(self::png());
        $csv = $this->file("id,name\n1,a\n");
        $missing = '/nonexistent/' . bin2hex(random_bytes(4));

        $results = $this->fakeMagika()->identifyPaths([$png, $csv, $missing, $png]);

        self::assertSame([$png, $csv, $missing], array_keys($results), 'keyed by path, duplicates removed');
        self::assertSame('png', $results[$png]->label);
        self::assertSame('image/png', $results[$png]->mimeType);
        self::assertSame('csv', $results[$csv]->label);
        self::assertTrue($results[$csv]->isText);
        self::assertSame('file_not_found_error', $results[$missing]->error);
    }

    public function testPathsWithSpacesAndUnicode(): void
    {
        $path = $this->file('%PDF-1.7', 'factura de año ñ');
        self::assertSame('pdf', $this->fakeMagika()->identifyPath($path)->label);
    }

    public function testEmptyListDoesNotStartPython(): void
    {
        self::assertSame([], (new Magika('/nonexistent/python'))->identifyPaths([]));
    }

    public function testVersion(): void
    {
        self::assertSame(['magika_version' => 'fake', 'model' => 'fake_model'], $this->fakeMagika()->version());
    }

    public function testMissingPython(): void
    {
        $magika = new Magika('/nonexistent/python3');
        self::assertFalse($magika->isAvailable());
        $this->expectExceptionObject(new MagikaException('Python interpreter not found: /nonexistent/python3', MagikaException::UNAVAILABLE));
        $magika->identifyPath(__FILE__);
    }

    public function testMissingHelper(): void
    {
        $magika = new Magika(PHP_BINARY, 5, '/nonexistent/helper.py');
        self::assertFalse($magika->isAvailable());
        $this->expectException(MagikaException::class);
        $this->expectExceptionCode(MagikaException::UNAVAILABLE);
        $magika->identifyPath(__FILE__);
    }

    public function testTimeoutKillsTheProcess(): void
    {
        $start = microtime(true);
        try {
            $this->fakeMagika('slow', 0.5)->identifyPath(__FILE__);
            self::fail('expected a timeout');
        } catch (MagikaException $e) {
            self::assertSame(MagikaException::TIMEOUT, $e->getCode());
        }
        self::assertLessThan(3, microtime(true) - $start);
    }

    public function testCrashKeepsStderr(): void
    {
        try {
            $this->fakeMagika('crash')->identifyPath(__FILE__);
            self::fail('expected a failure');
        } catch (MagikaException $e) {
            self::assertSame(MagikaException::FAILED, $e->getCode());
            self::assertStringContainsString('RuntimeError: boom', $e->getMessage());
            self::assertStringContainsString('Traceback', $e->stderr());
        }
    }

    public function testMagikaNotInstalled(): void
    {
        $this->expectException(MagikaException::class);
        $this->expectExceptionCode(MagikaException::UNAVAILABLE);
        $this->expectExceptionMessage("No module named 'magika'");
        $this->fakeMagika('noimport')->identifyPath(__FILE__);
    }

    public function testInvalidOutput(): void
    {
        $this->expectException(MagikaException::class);
        $this->expectExceptionCode(MagikaException::FAILED);
        $this->fakeMagika('garbage')->identifyPath(__FILE__);
    }

    public function testFromEnv(): void
    {
        self::assertNull(Magika::fromEnv([]));
        self::assertNull(Magika::fromEnv(['MAGIKA_PYTHON' => '  ']));
        self::assertInstanceOf(Magika::class, Magika::fromEnv(['MAGIKA_PYTHON' => '/usr/bin/python3', 'MAGIKA_TIMEOUT' => '5']));
    }
}
