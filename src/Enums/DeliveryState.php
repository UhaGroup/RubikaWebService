<?php

declare(strict_types=1);

namespace RubikaWS\Enums;

enum DeliveryState: string
{
    case Sent = 'sent';
    case Read = 'read';
    case Sending = 'sending';
    case Error = 'error';
    case NotFound = 'not_found';
}
