<?php

declare(strict_types=1);

namespace RubikaWS\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RubikaWS\Facades\RubikaWS;

class SendRubikaMessageJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $phone,
        public readonly string $message,
        public readonly bool $withId = true,
        public readonly ?string $trackingId = null,
    ) {}

    public function handle(): void
    {
        RubikaWS::sendMsg(
            phone: $this->phone,
            message: $this->message,
            withId: $this->withId,
            trackingId: $this->trackingId,
        );
    }
}
