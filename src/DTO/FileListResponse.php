<?php

declare(strict_types=1);

namespace RubikaWS\DTO;

readonly class FileListResponse
{
    /**
     * @param array<int, array{id: int, filename: string, type: string, size: int, date_created: string}> $filesList
     */
    public function __construct(
        public bool $status,
        public string $baseUrl,
        public array $filesList,
        public int $count,
        public int $total,
        public ?string $error = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            status: (bool) ($data['status'] ?? false),
            baseUrl: (string) ($data['base_url'] ?? ''),
            filesList: is_array($data['files_list'] ?? null) ? $data['files_list'] : [],
            count: (int) ($data['count'] ?? 0),
            total: (int) ($data['total'] ?? 0),
            error: isset($data['error']) ? (string) $data['error'] : null,
        );
    }

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'base_url' => $this->baseUrl,
            'files_list' => $this->filesList,
            'count' => $this->count,
            'total' => $this->total,
            'error' => $this->error,
        ];
    }
}
