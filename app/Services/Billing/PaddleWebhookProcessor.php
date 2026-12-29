<?php

namespace App\Services\Billing;

use App\Models\PaddleWebhookEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Applies a stored Paddle notification to the member's billing. Runs straight
 * after the webhook has been acknowledged, and again from
 * `paddle:retry-webhooks` for any event that failed.
 *
 * Subscription events are not applied from their payload: the subscription is
 * fetched from Paddle instead, so events arriving late or out of order always
 * leave the member on Paddle's current state rather than an older one.
 */
class PaddleWebhookProcessor
{
    public function __construct(
        private readonly PaddleGateway $paddle,
        private readonly PaddleSubscriptionSync $sync,
    ) {}

    public function process(PaddleWebhookEvent $event): bool
    {
        try {
            return DB::transaction(function () use ($event): bool {
                $locked = PaddleWebhookEvent::query()->lockForUpdate()->find($event->id);

                if ($locked === null || $locked->processed_at !== null) {
                    return true;
                }

                $this->apply($locked->event_type, (array) ($locked->payload['data'] ?? []));

                $locked->forceFill([
                    'processed_at' => now(),
                    'attempts' => $locked->attempts + 1,
                    'last_error' => null,
                ])->save();

                return true;
            });
        } catch (\Throwable $e) {
            $event->forceFill([
                'attempts' => $event->attempts + 1,
                'last_error' => mb_substr($e->getMessage(), 0, 2000),
            ])->save();

            Log::error('Could not process a Paddle webhook; it will be retried.', [
                'event' => $event->event_id,
                'type' => $event->event_type,
                'attempts' => $event->attempts,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function apply(string $type, array $data): void
    {
        match (true) {
            $type === 'transaction.completed' => $this->sync->completeTransaction($data),
            $type === 'transaction.payment_failed' => $this->paymentFailed($data),
            str_starts_with($type, 'subscription.') && filled($data['id'] ?? null) => $this->sync->syncSubscription($this->paddle->getSubscription($data['id'])),
            str_starts_with($type, 'adjustment.') => $this->sync->applyAdjustment($data),
            default => null,
        };
    }

    /**
     * A renewal (or the first charge after a trial) was declined. Paddle keeps
     * retrying it and marks the subscription past due, which keeps access for
     * Subscription::GRACE_DAYS; refreshing it here shows that straight away.
     *
     * @param  array<string, mixed>  $transaction
     */
    private function paymentFailed(array $transaction): void
    {
        Log::info('A Paddle payment failed.', [
            'transaction' => $transaction['id'] ?? null,
            'subscription' => $transaction['subscription_id'] ?? null,
            'user' => $transaction['custom_data']['user_id'] ?? null,
        ]);

        if (filled($transaction['subscription_id'] ?? null)) {
            $this->sync->syncSubscription($this->paddle->getSubscription($transaction['subscription_id']));
        }
    }
}
