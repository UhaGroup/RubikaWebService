<?php

declare(strict_types=1);

namespace RubikaWS\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RubikaWS\Facades\RubikaWS;

class SendRubikaFileJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $phone,
        public readonly string $path,
        public readonly ?string $caption = null,
        public readonly bool $withId = true,
        public readonly ?string $trackingId = null,
    ) {}

    public function handle(): void
    {
        RubikaWS::sendFile(
            phone: $this->phone,
            path: $this->path,
            caption: $this->caption,
            withId: $this->withId,
            trackingId: $this->trackingId,
        );
    }
}
