<?php

declare(strict_types=1);

namespace RubikaWS\Facades;

use Illuminate\Support\Facades\Facade;
use RubikaWS\Enums\LogType;
use RubikaWS\RubikaWSClient;

/**
 * @method static array status()
 * @method static bool isLoggedIn()
 * @method static bool isConnected()
 * @method static array requestOtp(string $phone)
 * @method static array submitOtp(string $code)
 * @method static array login(?string $phone = null, ?string $code = null)
 * @method static array sendMsg(string $phone, string $message, bool $withId = true, ?string $trackingId = null)
 * @method static array sendFile(string $phone, string $path, ?string $caption = null, bool $withId = true, ?string $trackingId = null)
 * @method static array sendImage(string $phone, string $path, ?string $caption = null, bool $withId = true, ?string $trackingId = null)
 * @method static array msgStatus(string $phone, string $id)
 * @method static array chats()
 * @method static array unread()
 * @method static array openChat(string $phone)
 * @method static array cleanInput(string $phone)
 * @method static array sendDrafted(string $phone)
 * @method static array messages(string $phone, int $limit = 20)
 * @method static array clearChatHistory(int|string $contactId)
 * @method static array clearConversion(int|string $contactId)
 * @method static array clearConversation(int|string $contactId)
 * @method static array contacts(?string $phone = null)
 * @method static array searchContact(string $phone)
 * @method static array addContact(string $phone, string $name)
 * @method static array renameContact(int|string $contactId, string $name)
 * @method static array deleteContact(int|string $contactId)
 * @method static array getListFiles(int $page = 1, int $count = 20)
 * @method static array files(int $page = 1, int $count = 20)
 * @method static array deleteFiles(array $ids)
 * @method static string downloadFile(int $fileId, ?string $saveToPath = null)
 * @method static string downloadMedia(string $filenameOrUrl, ?string $saveToPath = null)
 * @method static array logs(int|float $h = 6, LogType|string $type = LogType::All, int $limit = 500)
 * @method static array logsByMinutes(int $minutes = 10, LogType|string $type = LogType::All, int $limit = 500)
 * @method static array getMonitorLogs(int $min = 10, int $limit = 500)
 * @method static array getLogs(int $min = 10, int $limit = 500)
 * @method static array clearLogs(bool $justBackup = true)
 * @method static string screenshot(?string $saveToPath = null)
 *
 * @see \RubikaWS\RubikaWSClient
 */
class RubikaWS extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return RubikaWSClient::class;
    }
}
