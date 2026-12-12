<?php

namespace App\Jobs;

use App\Models\EmailDelivery;
use App\Services\EmailVariables;
use App\Services\ResendTemplateMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class SendTransactionalEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 20;

    public function __construct(public readonly int $deliveryId) {}

    /** @return list<int> */
    public function backoff(): array
    {
        return [15, 60, 240];
    }

    public function handle(ResendTemplateMail $mail, EmailVariables $variables): void
    {
        try {
            $retry = DB::transaction(function () use ($mail, $variables): bool {
                $delivery = EmailDelivery::query()->lockForUpdate()->find($this->deliveryId);
                if ($delivery === null || $delivery->status !== 'queued') {
                    return false;
                }
                if ($delivery->created_at->addHours(23)->lte(now())) {
                    $this->markFailed($delivery, 'The queued email expired.');

                    return false;
                }

                $delivery->increment('attempts');
                $user = $delivery->user;
                if ($user === null || ($values = $variables->resolve($delivery, $user)) === null) {
                    $this->markFailed($delivery, 'The recipient, source event or reset link is no longer eligible.');

                    return false;
                }

                $result = $mail->deliver($delivery->template, $user->email, $values, $delivery->event_key);
                if ($result['id'] !== null) {
                    $delivery->update([
                        'status' => 'accepted', 'provider_id' => $result['id'], 'accepted_at' => now(),
                        'failure' => null, 'reset_token' => null,
                    ]);

                    return false;
                }

                $reason = $result['error'] ?? 'Resend failed without a status.';
                if (! $result['retryable'] || $delivery->attempts >= $this->tries) {
                    $this->markFailed($delivery, $reason);
                } else {
                    $delivery->update(['failure' => $reason]);
                }

                return $result['retryable'];
            });
        } catch (Throwable) {
            throw new RuntimeException('Transactional email job could not complete its database operation.');
        }

        if ($retry) {
            throw new RuntimeException('Temporary transactional email failure.');
        }
    }

    public function failed(?Throwable $error): void
    {
        EmailDelivery::query()->whereKey($this->deliveryId)->where('status', 'queued')->update([
            'status' => 'failed', 'failed_at' => now(), 'failure' => 'Email delivery retries exhausted.', 'reset_token' => null,
        ]);
    }

    private function markFailed(EmailDelivery $delivery, string $reason): void
    {
        $delivery->update(['status' => 'failed', 'failed_at' => now(), 'failure' => $reason, 'reset_token' => null]);
    }
}
