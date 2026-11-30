<?php

declare(strict_types=1);

namespace RikyMds\Magika;

/**
 * Extensions expected for the MIME types finfo (libmagic) reports. Only used
 * when Magika is not available. It covers the common formats; for anything
 * else the verdict is null ("can't tell"), never "wrong".
 *
 * @internal
 */
final class MimeExtensions
{
    private const MAP = [
        // Documents
        'application/pdf' => ['pdf'],
        'application/msword' => ['doc', 'dot'],
        'application/vnd.ms-excel' => ['xls', 'xlt'],
        'application/vnd.ms-powerpoint' => ['ppt', 'pps', 'pot'],
        'application/cdfv2' => ['doc', 'xls', 'ppt', 'msg', 'msi'],
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['docx'],
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ['xlsx'],
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => ['pptx'],
        'application/vnd.oasis.opendocument.text' => ['odt'],
        'application/vnd.oasis.opendocument.spreadsheet' => ['ods'],
        'application/vnd.oasis.opendocument.presentation' => ['odp'],
        'application/epub+zip' => ['epub'],
        'application/rtf' => ['rtf'],
        'text/rtf' => ['rtf'],

        // Images
        'image/png' => ['png'],
        'image/jpeg' => ['jpg', 'jpeg', 'jpe', 'jfif'],
        'image/gif' => ['gif'],
        'image/webp' => ['webp'],
        'image/bmp' => ['bmp'],
        'image/x-ms-bmp' => ['bmp'],
        'image/tiff' => ['tif', 'tiff'],
        'image/svg+xml' => ['svg'],
        'image/x-icon' => ['ico'],
        'image/vnd.microsoft.icon' => ['ico'],
        'image/heic' => ['heic'],
        'image/heif' => ['heif', 'heic'],
        'image/avif' => ['avif'],
        'image/vnd.adobe.photoshop' => ['psd'],

        // Archives. Older libmagic versions report Office/Java/Android files as
        // plain ZIP, so those extensions are accepted for application/zip.
        'application/zip' => ['zip', 'docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp', 'jar', 'apk', 'epub'],
        'application/x-rar' => ['rar'],
        'application/vnd.rar' => ['rar'],
        'application/x-rar-compressed' => ['rar'],
        'application/x-7z-compressed' => ['7z'],
        'application/gzip' => ['gz', 'tgz'],
        'application/x-gzip' => ['gz', 'tgz'],
        'application/x-tar' => ['tar'],
        'application/x-bzip2' => ['bz2', 'tbz2'],
        'application/x-xz' => ['xz', 'txz'],
        'application/zstd' => ['zst'],
        'application/java-archive' => ['jar'],
        'application/vnd.android.package-archive' => ['apk'],
        'application/x-iso9660-image' => ['iso'],

        // Executables
        'application/x-dosexec' => ['exe', 'dll', 'sys', 'scr', 'ocx', 'cpl', 'efi'],
        'application/vnd.microsoft.portable-executable' => ['exe', 'dll', 'sys', 'scr', 'ocx', 'cpl', 'efi'],
        'application/x-msdownload' => ['exe', 'dll'],
        'application/x-msi' => ['msi'],
        'application/x-executable' => ['elf', 'bin', 'out'],
        'application/x-pie-executable' => ['elf', 'bin', 'out'],
        'application/x-sharedlib' => ['so'],
        'application/x-mach-binary' => ['dylib', 'bundle'],
        'application/wasm' => ['wasm'],

        // Text and code
        'text/plain' => ['txt', 'text', 'log', 'md', 'ini', 'cfg', 'conf', 'csv', 'tsv'],
        'text/csv' => ['csv'],
        'text/html' => ['html', 'htm', 'xhtml'],
        'text/xml' => ['xml', 'xsd', 'xsl', 'rss', 'svg'],
        'application/xml' => ['xml', 'xsd', 'xsl', 'rss', 'svg'],
        'application/json' => ['json', 'geojson'],
        'text/x-php' => ['php', 'phtml'],
        'text/x-python' => ['py'],
        'text/x-script.python' => ['py'],
        'text/x-shellscript' => ['sh', 'bash'],
        'text/javascript' => ['js', 'mjs', 'cjs'],
        'application/javascript' => ['js', 'mjs', 'cjs'],
        'text/css' => ['css'],
        'text/markdown' => ['md', 'markdown'],
        'text/x-c' => ['c', 'h'],
        'text/x-c++' => ['cpp', 'cc', 'hpp', 'h'],
        'text/x-java' => ['java'],

        // Audio and video
        'audio/mpeg' => ['mp3'],
        'audio/x-wav' => ['wav'],
        'audio/wav' => ['wav'],
        'audio/ogg' => ['ogg', 'oga', 'opus'],
        'audio/flac' => ['flac'],
        'audio/x-flac' => ['flac'],
        'audio/x-m4a' => ['m4a'],
        'audio/mp4' => ['m4a'],
        'video/mp4' => ['mp4', 'm4v'],
        'video/quicktime' => ['mov'],
        'video/x-matroska' => ['mkv'],
        'video/webm' => ['webm'],
        'video/x-msvideo' => ['avi'],

        // Data and fonts
        'application/vnd.sqlite3' => ['sqlite', 'sqlite3', 'db'],
        'application/x-sqlite3' => ['sqlite', 'sqlite3', 'db'],
        'font/woff' => ['woff'],
        'font/woff2' => ['woff2'],
        'font/ttf' => ['ttf'],
        'font/otf' => ['otf'],
        'font/sfnt' => ['ttf', 'otf'],
        'application/font-sfnt' => ['ttf', 'otf'],
    ];

    /**
     * @return list<string> Empty if the MIME type is not in the table.
     */
    public static function forMime(string $mimeType): array
    {
        $mime = strtolower(trim(explode(';', $mimeType, 2)[0]));

        return self::MAP[$mime] ?? [];
    }
}
