<?php

declare(strict_types=1);

namespace RubikaWS\DTO;

readonly class IncomingMessage
{
    public function __construct(
        public string $peerId,
        public string $sender,
        public string $text,
        public ?IncomingMedia $media,
        public string $timestamp,
        public array $raw = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            peerId: (string) ($data['peerId'] ?? ''),
            sender: (string) ($data['sender'] ?? ''),
            text: (string) ($data['text'] ?? ''),
            media: IncomingMedia::fromArray($data['media'] ?? null),
            timestamp: (string) ($data['timestamp'] ?? now()->toIso8601String()),
            raw: $data,
        );
    }

    public function hasMedia(): bool
    {
        return $this->media !== null;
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
            'peerId' => $this->peerId,
            'sender' => $this->sender,
            'contactId' => $this->extractContactId(),
            'text' => $this->text,
            'media' => $this->media?->toArray(),
            'timestamp' => $this->timestamp,
        ];
    }
}
