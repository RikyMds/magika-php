<?php

declare(strict_types=1);

namespace RikyMds\Magika;

/**
 * Finds out what a file really is, and whether its extension fits.
 *
 * Uses Magika when it is configured and working, and falls back to PHP's finfo
 * otherwise, without throwing: if Python is missing, too slow or crashes, you
 * still get an answer. lastError() tells you why Magika was skipped.
 *
 *     $detector = new FileTypeDetector(Magika::fromEnv());
 *     $d = $detector->detect($_FILES['doc']['tmp_name'], $_FILES['doc']['name']);
 *     if (!$d->isAllowed(['pdf'])) { ... reject ... }
 */
final class FileTypeDetector
{
    private ?MagikaException $lastError = null;
    private ?\finfo $finfo = null;

    public function __construct(private ?Magika $magika = null)
    {
    }

    /**
     * @param string      $path     File to analyse (e.g. $_FILES[...]['tmp_name']).
     * @param string|null $fileName Name the file claims (e.g. $_FILES[...]['name']).
     *                              Defaults to the path's own name.
     */
    public function detect(string $path, ?string $fileName = null): Detection
    {
        return $this->detectMany([$path => $fileName ?? $path])[$path];
    }

    /**
     * Several files with a single Magika run (much faster than calling detect()
     * in a loop).
     *
     * @param array<string, string|null> $files path => claimed file name (null = use the path)
     *
     * @return array<string, Detection> Keyed by path.
     */
    public function detectMany(array $files): array
    {
        $this->lastError = null;
        $magikaResults = [];
        if ($this->magika !== null && $files !== []) {
            try {
                $magikaResults = $this->magika->identifyPaths(array_map('strval', array_keys($files)));
            } catch (MagikaException $e) {
                $this->lastError = $e;
            }
        }

        $detections = [];
        foreach ($files as $path => $fileName) {
            $path = (string) $path;
            $detections[$path] = $this->build(
                $path,
                Extension::fromFileName($fileName ?? $path),
                $magikaResults[$path] ?? null,
            );
        }

        return $detections;
    }

    /**
     * Why Magika was not used in the last detect()/detectMany() call, or null
     * if it ran (or was never configured). Log it: a fallback that happens on
     * every request usually means a broken installation.
     */
    public function lastError(): ?MagikaException
    {
        return $this->lastError;
    }

    private function build(string $path, string $ext, ?Result $magika): Detection
    {
        $finfoMime = $this->finfoMime($path);

        if ($magika !== null && $magika->isKnown()) {
            return new Detection(
                path: $path,
                declaredExtension: $ext,
                detector: Detection::DETECTOR_MAGIKA,
                mimeType: $magika->mimeType,
                label: $magika->label,
                description: $magika->description,
                realExtensions: $magika->extensions,
                extensionMatches: $magika->extensionMatches($ext),
                confidence: $magika->confidence(),
                magika: $magika,
                finfoMimeType: $finfoMime,
            );
        }

        $real = $finfoMime !== null ? MimeExtensions::forMime($finfoMime) : [];
        $matches = null;
        if ($ext !== '' && $real !== []) {
            $matches = in_array($ext, $real, true);
            // Generic text: only a match counts (a .yml or .toml is plain text too).
            if (!$matches && str_starts_with((string) $finfoMime, 'text/plain')) {
                $matches = null;
            }
        }

        return new Detection(
            path: $path,
            declaredExtension: $ext,
            detector: Detection::DETECTOR_FINFO,
            mimeType: $finfoMime !== null && $finfoMime !== 'application/octet-stream' ? $finfoMime : null,
            label: null,
            description: null,
            realExtensions: $real,
            extensionMatches: $matches,
            confidence: null,
            magika: $magika,
            finfoMimeType: $finfoMime,
        );
    }

    private function finfoMime(string $path): ?string
    {
        if (!class_exists(\finfo::class) || !is_file($path)) {
            return null;
        }
        $this->finfo ??= new \finfo(FILEINFO_MIME_TYPE);
        $mime = @$this->finfo->file($path);

        return is_string($mime) && $mime !== '' ? $mime : null;
    }
}
