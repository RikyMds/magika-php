<?php

declare(strict_types=1);

namespace RikyMds\Magika\Tests;

use RikyMds\Magika\Magika;

abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/magika-php-tests-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    /**
     * A Magika instance that runs a PHP stand-in instead of Python.
     */
    protected function fakeMagika(string $helper = 'fake', float $timeout = 10.0): Magika
    {
        return new Magika(PHP_BINARY, $timeout, __DIR__ . "/fixtures/{$helper}_helper.php");
    }

    /**
     * Writes a file whose name has no extension, like an upload's tmp_name.
     */
    protected function file(string $content, string $name = 'upload'): string
    {
        $path = $this->dir . '/' . $name . '-' . bin2hex(random_bytes(3));
        file_put_contents($path, $content);

        return $path;
    }

    protected static function png(): string
    {
        return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    }
}
