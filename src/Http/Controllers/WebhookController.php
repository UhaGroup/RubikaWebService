<?php

declare(strict_types=1);

namespace RubikaWS\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use RubikaWS\DTO\IncomingMessage;
use RubikaWS\Events\RubikaMessageReceived;

class WebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = trim((string) config('rubika-ws.webhook.secret', ''));

        if ($secret !== '') {
            $headerSecret = trim((string) $request->header('X-Webhook-Secret', ''));
            $querySecret = trim((string) $request->query('secret', ''));

            if (!hash_equals($secret, $headerSecret) && !hash_equals($secret, $querySecret)) {
                return response()->json(['error' => 'Unauthorized webhook'], 401);
            }
        }

        $message = IncomingMessage::fromArray($request->all());

        RubikaMessageReceived::dispatch($message);

        return response()->json(['status' => 'ok']);
    }
}
