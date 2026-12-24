<?php

namespace App\Http\Controllers;

use App\Models\PaddleWebhookEvent;
use App\Services\Billing\PaddleGateway;
use App\Services\Billing\PaddleWebhookProcessor;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

// POST /paddle/webhook — add this as a notification destination in Paddle
// (Developer tools → Notifications) with these events: transaction.completed,
// transaction.payment_failed, subscription.created, subscription.updated,
// subscription.trialing, subscription.activated, subscription.past_due,
// subscription.canceled, subscription.paused, subscription.resumed,
// adjustment.created and adjustment.updated. Paste the destination's secret
// key into PADDLE_LIVE_WEBHOOK_SECRET (or PADDLE_SANDBOX_WEBHOOK_SECRET for the
// sandbox destination).
//
// The signature is checked against the raw body, the event is stored (its id
// is unique, so redeliveries are acknowledged without being applied again),
// Paddle gets its 200 straight away, and the event is processed once the
// response has been sent. Failures are retried by `paddle:retry-webhooks`.
class PaddleWebhookController extends Controller
{
    public function __invoke(Request $request, PaddleGateway $paddle): Response
    {
        try {
            $event = $paddle->verifyWebhook($request->getContent(), (string) $request->header('Paddle-Signature'));
        } catch (\Throwable $e) {
            Log::warning('Rejected a Paddle webhook.', ['error' => $e->getMessage()]);

            return response('Invalid signature', 400);
        }

        $eventId = (string) ($event['event_id'] ?? '');

        if ($eventId === '') {
            return response('Missing event id', 400);
        }

        $stored = PaddleWebhookEvent::query()->firstOrCreate(['event_id' => $eventId], [
            'event_type' => (string) ($event['event_type'] ?? ''),
            'occurred_at' => isset($event['occurred_at']) ? Carbon::parse($event['occurred_at']) : null,
            'payload' => $event,
        ]);

        if ($stored->processed_at === null) {
            app()->terminating(fn () => app(PaddleWebhookProcessor::class)->process($stored));
        }

        return response('OK');
    }
}
