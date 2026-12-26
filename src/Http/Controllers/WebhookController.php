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
        $secret = config('rubika-ws.webhook.secret');

        if ($secret && $request->header('X-Webhook-Secret') !== $secret && $request->query('secret') !== $secret) {
            return response()->json(['error' => 'Unauthorized webhook'], 401);
        }

        $message = IncomingMessage::fromArray($request->all());

        RubikaMessageReceived::dispatch($message);

        return response()->json(['status' => 'ok']);
    }
}
