<?php

declare(strict_types=1);

namespace RubikaWS;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RubikaWS\Enums\LogType;
use RubikaWS\Exceptions\InvalidMediaException;
use RubikaWS\Exceptions\RubikaWSException;

class RubikaWSClient
{
    protected string $baseUrl;

    public function __construct(
        string $baseUrl,
        protected string $apiKey,
        protected int $timeout = 60,
        protected int $connectTimeout = 10,
        protected int $retryTimes = 0,
        protected int $retrySleepMs = 500,
        protected array $allowedImageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'],
    ) {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    protected function client(): PendingRequest
    {
        $request = Http::baseUrl($this->baseUrl)
            ->withHeaders([
                'X-API-Key' => $this->apiKey,
                'Accept' => 'application/json',
            ])
            ->timeout($this->timeout)
            ->connectTimeout($this->connectTimeout);

        if ($this->retryTimes > 0) {
            $request->retry($this->retryTimes, $this->retrySleepMs, throw: false);
        }

        return $request;
    }

    protected function handleJsonResponse(Response $response): array
    {
        $json = $response->json();

        if ($response->failed()) {
            $error = is_array($json)
                ? (string) ($json['error'] ?? $json['message'] ?? $response->body())
                : $response->body();

            throw new RubikaWSException(
                message: $error !== '' ? $error : "RubikaWS HTTP error {$response->status()}",
                statusCode: $response->status(),
                responseBody: is_array($json) ? $json : null,
            );
        }

        return is_array($json) ? $json : ['raw' => $response->body()];
    }

    protected function normalizePhone(string $phone): string
    {
        return preg_replace('/\s+/', '', trim($phone)) ?? trim($phone);
    }

    // -------------------------------------------------------------------------
    // Status & Authentication
    // -------------------------------------------------------------------------

    public function status(): array
    {
        return $this->handleJsonResponse($this->client()->get('/status'));
    }

    public function isLoggedIn(): bool
    {
        return (bool) ($this->status()['loggedIn'] ?? false);
    }

    public function isConnected(): bool
    {
        return (bool) ($this->status()['connected'] ?? false);
    }

    public function requestOtp(string $phone): array
    {
        return $this->handleJsonResponse(
            $this->client()->post('/auth/request-otp', [
                'phone' => $this->normalizePhone($phone),
            ])
        );
    }

    public function submitOtp(string $code): array
    {
        return $this->handleJsonResponse(
            $this->client()->post('/auth/submit-otp', [
                'code' => trim($code),
            ])
        );
    }

    // -------------------------------------------------------------------------
    // Messaging & Media Sending
    // -------------------------------------------------------------------------

    public function sendMsg(
        string $phone,
        string $message,
        bool $withId = true,
        ?string $trackingId = null,
    ): array {
        $cleanPhone = $this->normalizePhone($phone);

        if ($withId) {
            $payload = [
                'phone' => $cleanPhone,
                'text' => $message,
            ];

            if ($trackingId !== null && trim($trackingId) !== '') {
                $payload['trackingId'] = trim($trackingId);
            }

            return $this->handleJsonResponse(
                $this->client()->post('/messages/send-with-id', $payload)
            );
        }

        return $this->handleJsonResponse(
            $this->client()->post('/send-message', [
                'phone' => $cleanPhone,
                'text' => $message,
            ])
        );
    }

    public function sendFile(
        string $phone,
        string $path,
        ?string $caption = null,
        bool $withId = true,
        ?string $trackingId = null,
    ): array {
        if (!is_file($path) || !is_readable($path)) {
            throw new InvalidMediaException("File not found or not readable: {$path}");
        }

        $endpoint = $withId ? '/files/send-with-id' : '/send-file';
        $fields = [
            'phone' => $this->normalizePhone($phone),
            'caption' => $caption ?? '',
        ];

        if ($withId && $trackingId !== null && trim($trackingId) !== '') {
            $fields['trackingId'] = trim($trackingId);
        }

        $stream = fopen($path, 'rb');

        if ($stream === false) {
            throw new InvalidMediaException("Unable to open file: {$path}");
        }

        try {
            $response = $this->client()
                ->attach('file', $stream, basename($path))
                ->post($endpoint, $fields);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        return $this->handleJsonResponse($response);
    }

    public function sendImage(
        string $phone,
        string $path,
        ?string $caption = null,
        bool $withId = true,
        ?string $trackingId = null,
    ): array {
        if (!is_file($path) || !is_readable($path)) {
            throw new InvalidMediaException("Image not found or not readable: {$path}");
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (!in_array($ext, $this->allowedImageExtensions, true)) {
            throw new InvalidMediaException("Unsupported image extension: .{$ext}");
        }

        return $this->sendFile(
            phone: $phone,
            path: $path,
            caption: $caption,
            withId: $withId,
            trackingId: $trackingId,
        );
    }

    public function msgStatus(string $phone, string $id): array
    {
        return $this->handleJsonResponse(
            $this->client()->post('/messages/status', [
                'phone' => $this->normalizePhone($phone),
                'id' => trim($id),
            ])
        );
    }

    // -------------------------------------------------------------------------
    // Chats, Drafts, Input & Messages
    // -------------------------------------------------------------------------

    public function chats(): array
    {
        return $this->handleJsonResponse($this->client()->get('/chats'));
    }

    public function unread(): array
    {
        return $this->handleJsonResponse($this->client()->get('/chats/unread'));
    }

    public function openChat(string $phone): array
    {
        return $this->handleJsonResponse(
            $this->client()->post('/chats/open', [
                'phone' => $this->normalizePhone($phone),
            ])
        );
    }

    public function cleanInput(string $phone): array
    {
        return $this->handleJsonResponse(
            $this->client()->post('/chats/clean-input', [
                'phone' => $this->normalizePhone($phone),
            ])
        );
    }

    public function sendDrafted(string $phone): array
    {
        return $this->handleJsonResponse(
            $this->client()->post('/chats/send-drafted', [
                'phone' => $this->normalizePhone($phone),
            ])
        );
    }

    public function messages(string $phone, int $limit = 20): array
    {
        return $this->handleJsonResponse(
            $this->client()->post('/chats/messages', [
                'phone' => $this->normalizePhone($phone),
                'limit' => max(1, $limit),
            ])
        );
    }

    // -------------------------------------------------------------------------
    // Contacts
    // -------------------------------------------------------------------------

    public function contacts(?string $phone = null): array
    {
        if ($phone !== null && trim($phone) !== '') {
            return $this->searchContact($phone);
        }

        return $this->chats();
    }

    public function searchContact(string $phone): array
    {
        return $this->handleJsonResponse(
            $this->client()->post('/contacts/search', [
                'phone' => $this->normalizePhone($phone),
            ])
        );
    }

    public function addContact(string $phone): array
    {
        return $this->handleJsonResponse(
            $this->client()->post('/contacts/add', [
                'phone' => $this->normalizePhone($phone),
            ])
        );
    }

    // -------------------------------------------------------------------------
    // Logs, Media & Debug
    // -------------------------------------------------------------------------

    public function logs(int|float $h = 6, LogType|string $type = LogType::All, int $limit = 500): array
    {
        $minutes = max(1, (int) round($h * 60));

        return $this->logsByMinutes(
            minutes: $minutes,
            type: $type,
            limit: $limit,
        );
    }

    public function logsByMinutes(int $minutes = 10, LogType|string $type = LogType::All, int $limit = 500): array
    {
        $typeValue = $type instanceof LogType ? $type->value : strtolower(trim($type));

        return $this->handleJsonResponse(
            $this->client()->get('/logs', [
                'minutes' => max(1, $minutes),
                'type' => $typeValue,
                'limit' => max(1, min(5000, $limit)),
            ])
        );
    }

    public function screenshot(?string $saveToPath = null): string
    {
        $response = $this->client()->get('/debug/screenshot');

        if ($response->failed()) {
            throw new RubikaWSException(
                message: 'Failed to capture screenshot',
                statusCode: $response->status(),
            );
        }

        $binary = $response->body();

        if ($saveToPath !== null) {
            $dir = dirname($saveToPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            file_put_contents($saveToPath, $binary);
        }

        return $binary;
    }

    public function downloadMedia(string $filenameOrUrl, ?string $saveToPath = null): string
    {
        $url = str_starts_with($filenameOrUrl, 'http://') || str_starts_with($filenameOrUrl, 'https://')
            ? $filenameOrUrl
            : $this->baseUrl . '/media/' . ltrim($filenameOrUrl, '/');

        $response = Http::timeout($this->timeout)
            ->connectTimeout($this->connectTimeout)
            ->get($url);

        if ($response->failed()) {
            throw new RubikaWSException(
                message: "Failed to download media: {$url}",
                statusCode: $response->status(),
            );
        }

        $binary = $response->body();

        if ($saveToPath !== null) {
            $dir = dirname($saveToPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            file_put_contents($saveToPath, $binary);
        }

        return $binary;
    }
}
