<?php

declare(strict_types=1);

namespace RubikaWS\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RubikaWS\DTO\IncomingMessage;

class RubikaMessageReceived
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly IncomingMessage $message,
    ) {}
}
