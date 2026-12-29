<?php

namespace App\Console\Commands;

use App\Models\PaddleWebhookEvent;
use App\Services\Billing\PaddleWebhookProcessor;
use Illuminate\Console\Command;

class RetryPaddleWebhooks extends Command
{
    protected $signature = 'paddle:retry-webhooks {--all : Also retry events that already used up their attempts}';

    protected $description = 'Process stored Paddle webhooks that have not been applied yet (failed, or interrupted)';

    public function handle(PaddleWebhookProcessor $processor): int
    {
        $events = PaddleWebhookEvent::query()
            ->whereNull('processed_at')
            // Leave a moment for the run straight after the webhook's own response.
            ->where('created_at', '<=', now()->subMinute())
            ->when(! $this->option('all'), fn ($query) => $query->where('attempts', '<', PaddleWebhookEvent::MAX_ATTEMPTS))
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get();

        $failed = $events->reject(fn (PaddleWebhookEvent $event) => $processor->process($event))->count();

        $this->info("Processed {$events->count()} Paddle webhooks ({$failed} failed).");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
