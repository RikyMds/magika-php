<?php

declare(strict_types=1);

namespace RikyMds\Magika;

/**
 * What Magika says about one file.
 */
final class Result
{
    /**
     * @param list<string> $extensions Extensions Magika expects for this content, lower case, without the dot.
     */
    private function __construct(
        public readonly string $path,
        public readonly ?string $label,
        public readonly ?string $mimeType,
        public readonly ?string $description,
        public readonly ?string $group,
        public readonly array $extensions,
        public readonly bool $isText,
        public readonly float $score,
        public readonly ?string $error,
    ) {
    }

    /**
     * @param array<string, mixed> $raw One entry of the helper's "results" object.
     */
    public static function fromArray(string $path, array $raw): self
    {
        if (isset($raw['error']) || !isset($raw['label'])) {
            return self::failed($path, (string) ($raw['error'] ?? 'invalid_result'));
        }

        return new self(
            path: $path,
            label: (string) $raw['label'],
            mimeType: isset($raw['mime_type']) && $raw['mime_type'] !== '' ? (string) $raw['mime_type'] : null,
            description: isset($raw['description']) ? (string) $raw['description'] : null,
            group: isset($raw['group']) ? (string) $raw['group'] : null,
            extensions: array_values(array_map(
                static fn ($e): string => strtolower(ltrim((string) $e, '.')),
                (array) ($raw['extensions'] ?? []),
            )),
            isText: (bool) ($raw['is_text'] ?? false),
            score: (float) ($raw['score'] ?? 0.0),
            error: null,
        );
    }

    public static function failed(string $path, string $error): self
    {
        return new self($path, null, null, null, null, [], false, 0.0, $error);
    }

    public function isOk(): bool
    {
        return $this->error === null;
    }

    /**
     * True when Magika recognised the content (it answered, and not with "unknown").
     */
    public function isKnown(): bool
    {
        return $this->isOk() && $this->label !== 'unknown';
    }

    /**
     * Does this extension ("pdf", ".PDF") fit the file's content?
     *
     * Returns null when there is nothing to compare: Magika failed or said
     * "unknown", the extension is empty, or Magika has no extensions for this
     * content type. For generic text ("txt") only a match counts: a text file
     * called .log or .cfg is not suspicious just because it is not called .txt,
     * so that case also returns null.
     */
    public function extensionMatches(string $extension): ?bool
    {
        $ext = Extension::normalize($extension);
        if (!$this->isKnown() || $ext === '' || $this->extensions === []) {
            return null;
        }
        $matches = in_array($ext, $this->extensions, true);
        if ($this->label === 'txt' && !$matches) {
            return null;
        }

        return $matches;
    }

    /**
     * Same as extensionMatches(), taking the extension from a file name
     * ("invoice.pdf"). Useful with $_FILES[...]['name'], since the uploaded
     * temporary file has no extension.
     */
    public function fileNameMatches(string $fileName): ?bool
    {
        return $this->extensionMatches(Extension::fromFileName($fileName));
    }

    /**
     * Score as a whole percentage (0-100).
     */
    public function confidence(): int
    {
        return (int) round($this->score * 100);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'path'        => $this->path,
            'label'       => $this->label,
            'mime_type'   => $this->mimeType,
            'description' => $this->description,
            'group'       => $this->group,
            'extensions'  => $this->extensions,
            'is_text'     => $this->isText,
            'score'       => $this->score,
            'error'       => $this->error,
        ];
    }
}
