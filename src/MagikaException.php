<?php

declare(strict_types=1);

namespace RikyMds\Magika;

/**
 * Magika could not run. The code tells you why:
 *
 *  - UNAVAILABLE: proc_open() disabled, Python or the helper not found, or the
 *    `magika` package cannot be imported. A configuration problem.
 *  - TIMEOUT:     the process did not finish in time and was killed.
 *  - FAILED:      the process ran but crashed or returned invalid output.
 *
 * In every case FileTypeDetector falls back to finfo on its own.
 */
final class MagikaException extends \RuntimeException
{
    public const UNAVAILABLE = 1;
    public const TIMEOUT = 2;
    public const FAILED = 3;

    public function __construct(string $message, int $code, private string $stderr = '')
    {
        parent::__construct($message, $code);
    }

    /**
     * Everything the Python process wrote to stderr (may be empty).
     */
    public function stderr(): string
    {
        return $this->stderr;
    }
}
