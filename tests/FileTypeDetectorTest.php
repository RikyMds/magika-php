<?php

declare(strict_types=1);

namespace RikyMds\Magika\Tests;

use RikyMds\Magika\Detection;
use RikyMds\Magika\FileTypeDetector;
use RikyMds\Magika\MagikaException;

final class FileTypeDetectorTest extends TestCase
{
    public function testMagikaDecidesWhenAvailable(): void
    {
        $path = $this->file(self::png());
        $d = (new FileTypeDetector($this->fakeMagika()))->detect($path, 'invoice.pdf');

        self::assertSame(Detection::DETECTOR_MAGIKA, $d->detector);
        self::assertSame('pdf', $d->declaredExtension);
        self::assertSame('png', $d->label);
        self::assertSame('image/png', $d->mimeType);
        self::assertFalse($d->extensionMatches);
        self::assertTrue($d->isMismatch());
        self::assertSame(99, $d->confidence);
        self::assertTrue($d->isAllowed(['jpg', 'PNG']));
        self::assertFalse($d->isAllowed(['pdf']));
        self::assertSame('image/png', $d->finfoMimeType);
    }

    public function testDetectManyUsesOneRunAndKeepsNames(): void
    {
        $exe = $this->file("MZ\x90\x00");
        $pdf = $this->file('%PDF-1.4');
        $detector = new FileTypeDetector($this->fakeMagika());
        $all = $detector->detectMany([$exe => 'holiday.jpg', $pdf => 'report.pdf']);

        self::assertNull($detector->lastError());
        self::assertTrue($all[$exe]->isMismatch());
        self::assertSame(['exe', 'dll'], $all[$exe]->realExtensions);
        self::assertTrue($all[$pdf]->extensionMatches);
    }

    public function testGenericTextWithAnotherExtensionIsNotAMismatch(): void
    {
        $d = (new FileTypeDetector($this->fakeMagika()))->detect($this->file('hello world'), 'server.log');
        self::assertNull($d->extensionMatches);
        self::assertFalse($d->isMismatch());
    }

    public function testFallsBackToFinfoWhenMagikaCrashes(): void
    {
        $detector = new FileTypeDetector($this->fakeMagika('crash'));
        $d = $detector->detect($this->file(self::png()), 'photo.pdf');

        self::assertSame(Detection::DETECTOR_FINFO, $d->detector);
        self::assertSame('image/png', $d->mimeType);
        self::assertFalse($d->extensionMatches);
        self::assertNull($d->confidence);
        self::assertNull($d->label);
        self::assertInstanceOf(MagikaException::class, $detector->lastError());
        self::assertSame(MagikaException::FAILED, $detector->lastError()->getCode());
    }

    public function testFallsBackToFinfoWhenMagikaSaysUnknown(): void
    {
        $detector = new FileTypeDetector($this->fakeMagika());
        $d = $detector->detect($this->file(self::png() . str_repeat("\0", 10)), 'x.png');
        self::assertSame(Detection::DETECTOR_MAGIKA, $d->detector, 'the fake knows PNG');

        $d = $detector->detect($this->file("\x01\x02\x03\x04random"), 'x.bin');
        self::assertSame(Detection::DETECTOR_FINFO, $d->detector);
        self::assertNotNull($d->magika);
        self::assertSame('unknown', $d->magika->label);
        self::assertNull($detector->lastError(), 'unknown is an answer, not an error');
    }

    public function testFinfoOnly(): void
    {
        $detector = new FileTypeDetector();
        $png = $detector->detect($this->file(self::png()), 'logo.png');
        self::assertSame(Detection::DETECTOR_FINFO, $png->detector);
        self::assertTrue($png->extensionMatches);
        self::assertNull($detector->lastError());

        $text = $detector->detect($this->file("key: value\nother: 1\n"), 'config.yml');
        self::assertSame('text/plain', $text->mimeType);
        self::assertNull($text->extensionMatches, 'plain text named .yml is not a mismatch');

        $noExt = $detector->detect($this->file(self::png()), 'README');
        self::assertNull($noExt->extensionMatches);
        self::assertTrue($noExt->isAllowed(['png']));
    }

    public function testFileNameDefaultsToPath(): void
    {
        $d = (new FileTypeDetector())->detect(__FILE__);
        self::assertSame('php', $d->declaredExtension);
    }
}
