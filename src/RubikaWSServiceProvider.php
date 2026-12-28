<?php

declare(strict_types=1);

namespace RubikaWS;

use Illuminate\Support\ServiceProvider;
use RubikaWS\Console\Commands\RubikaLoginCommand;

class RubikaWSServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/rubika-ws.php', 'rubika-ws');

        $this->app->singleton(RubikaWSClient::class, function ($app): RubikaWSClient {
            $config = $app['config']->get('rubika-ws', []);

            return new RubikaWSClient(
                baseUrl: (string) ($config['base_url'] ?? 'http://localhost:3000'),
                apiKey: (string) ($config['api_key'] ?? ''),
                timeout: (int) ($config['timeout'] ?? 60),
                connectTimeout: (int) ($config['connect_timeout'] ?? 10),
                retryTimes: (int) ($config['retry_times'] ?? 0),
                retrySleepMs: (int) ($config['retry_sleep_ms'] ?? 500),
                allowedImageExtensions: (array) ($config['allowed_image_extensions'] ?? ['jpg', 'jpeg', 'png', 'gif', 'webp']),
            );
        });

        $this->app->alias(RubikaWSClient::class, 'rubika-ws');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/rubika-ws.php' => config_path('rubika-ws.php'),
            ], 'rubika-ws-config');

            $this->commands([
                RubikaLoginCommand::class,
            ]);
        }

        if (config('rubika-ws.webhook.enabled', true)) {
            $this->loadRoutesFrom(__DIR__ . '/../routes/webhook.php');
        }
    }
}
