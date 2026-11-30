<?php

declare(strict_types=1);

namespace RikyMds\Magika\Tests;

use PHPUnit\Framework\Attributes\Group;
use RikyMds\Magika\Detection;
use RikyMds\Magika\FileTypeDetector;
use RikyMds\Magika\Magika;

/**
 * Runs the real Python helper with the real Magika. Skipped unless
 * MAGIKA_PYTHON points to a Python that has `magika` installed.
 */
#[Group('integration')]
final class IntegrationTest extends TestCase
{
    private Magika $magika;

    protected function setUp(): void
    {
        parent::setUp();
        $magika = Magika::fromEnv();
        if ($magika === null) {
            self::markTestSkipped('Set MAGIKA_PYTHON to run the integration tests.');
        }
        $this->magika = $magika;
    }

    public function testRealDetection(): void
    {
        $png = $this->file(self::png());
        $csv = $this->file("id,name,price\n1,apple,0.5\n2,pear,0.7\n3,plum,0.9\n4,kiwi,0.4\n");
        $php = $this->file("<?php\n\nnamespace App;\n\nfinal class Invoice\n{\n    public function total(): int\n    {\n        return array_sum(\$this->lines);\n    }\n}\n");

        $detector = new FileTypeDetector($this->magika);
        $all = $detector->detectMany([$png => 'invoice.pdf', $csv => 'data.csv', $php => 'image.jpg']);

        self::assertNull($detector->lastError(), (string) $detector->lastError()?->stderr());
        self::assertSame(Detection::DETECTOR_MAGIKA, $all[$png]->detector);
        self::assertSame('png', $all[$png]->label);
        self::assertTrue($all[$png]->isMismatch());
        self::assertSame('csv', $all[$csv]->label);
        self::assertTrue($all[$csv]->extensionMatches);
        self::assertSame('php', $all[$php]->label);
        self::assertTrue($all[$php]->isMismatch());
    }

    public function testVersion(): void
    {
        $v = $this->magika->version();
        self::assertNotEmpty($v['magika_version']);
    }
}
