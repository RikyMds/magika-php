<?php

declare(strict_types=1);

namespace RikyMds\Magika;

/**
 * What FileTypeDetector found out about one file.
 */
final class Detection
{
    public const DETECTOR_MAGIKA = 'magika';
    public const DETECTOR_FINFO = 'finfo';

    /**
     * @param list<string> $realExtensions Extensions that fit the content (empty if unknown).
     */
    public function __construct(
        /** Path of the file that was analysed (e.g. the upload's tmp_name). */
        public readonly string $path,
        /** Extension the file claims to have, from the name you passed ("" if none). */
        public readonly string $declaredExtension,
        /** "magika" or "finfo": which engine decided. */
        public readonly string $detector,
        /** Real MIME type of the content, or null if unknown. */
        public readonly ?string $mimeType,
        /** Magika's label ("pdf", "png", "csv"…), null when finfo decided. */
        public readonly ?string $label,
        /** Human-readable type ("PDF document"), null when finfo decided. */
        public readonly ?string $description,
        public readonly array $realExtensions,
        /**
         * Does the declared extension fit the content? null = can't tell
         * (unknown content, no extension, or generic text with another extension).
         */
        public readonly ?bool $extensionMatches,
        /** Magika's confidence 0-100, null when finfo decided. */
        public readonly ?int $confidence,
        /** Full Magika result when Magika ran for this file. */
        public readonly ?Result $magika,
        /** MIME type according to finfo, always computed when ext-fileinfo is loaded. */
        public readonly ?string $finfoMimeType,
    ) {
    }

    /**
     * The opposite of extensionMatches === true: the extension is known not to
     * fit the content. False when it fits or when it can't be told.
     */
    public function isMismatch(): bool
    {
        return $this->extensionMatches === false;
    }

    /**
     * Upload validation: is the real content one of these types, whatever the
     * file is called? Pass extensions: ['pdf', 'png', 'jpg'].
     *
     * Strict: unknown content is not allowed.
     *
     * @param list<string> $allowedExtensions
     */
    public function isAllowed(array $allowedExtensions): bool
    {
        $allowed = array_map([Extension::class, 'normalize'], $allowedExtensions);

        return array_intersect($this->realExtensions, $allowed) !== [];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'path'               => $this->path,
            'declared_extension' => $this->declaredExtension,
            'detector'           => $this->detector,
            'mime_type'          => $this->mimeType,
            'label'              => $this->label,
            'description'        => $this->description,
            'real_extensions'    => $this->realExtensions,
            'extension_matches'  => $this->extensionMatches,
            'confidence'         => $this->confidence,
            'finfo_mime_type'    => $this->finfoMimeType,
        ];
    }
}
