<?php

declare(strict_types=1);

namespace RikyMds\Magika;

/**
 * @internal
 */
final class Extension
{
    /**
     * "PDF" or ".pdf" -> "pdf".
     */
    public static function normalize(string $extension): string
    {
        return strtolower(ltrim(trim($extension), '.'));
    }

    /**
     * "Invoice.final.PDF" -> "pdf", "C:\tmp\a.png" -> "png", "README" -> "",
     * ".htaccess" -> "" (a leading dot marks a hidden file, not an extension).
     */
    public static function fromFileName(string $fileName): string
    {
        $base = basename(str_replace('\\', '/', trim($fileName)));
        $dot = strrpos($base, '.');
        if ($dot === false || $dot === 0) {
            return '';
        }

        return strtolower(substr($base, $dot + 1));
    }
}
