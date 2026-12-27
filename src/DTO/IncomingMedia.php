<?php

declare(strict_types=1);

namespace RubikaWS\DTO;

readonly class IncomingMedia
{
    public function __construct(
        public string $mime,
        public ?string $originalName,
        public ?int $size,
        public ?string $filename,
        public string $downloadUrl,
        public ?int $fileId = null,
    ) {}

    public static function fromArray(?array $data): ?self
    {
        if (empty($data) || empty($data['downloadUrl'])) {
            return null;
        }

        return new self(
            mime: (string) ($data['mime'] ?? 'application/octet-stream'),
            originalName: isset($data['originalName']) ? (string) $data['originalName'] : null,
            size: isset($data['size']) ? (int) $data['size'] : null,
            filename: isset($data['filename']) ? (string) $data['filename'] : null,
            downloadUrl: (string) $data['downloadUrl'],
            fileId: isset($data['fileId']) ? (int) $data['fileId'] : null,
        );
    }

    public function extractContactId(): ?int
    {
        if (preg_match('/\bC(\d+)$/i', trim($this->sender), $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    public function toArray(): array
    {
        return [
            'fileId' => $this->fileId,
            'mime' => $this->mime,
            'originalName' => $this->originalName,
            'size' => $this->size,
            'filename' => $this->filename,
            'downloadUrl' => $this->downloadUrl,
        ];
    }
}
