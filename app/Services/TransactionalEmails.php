<?php

namespace App\Services;

use App\Enums\EmailTemplate;
use App\Jobs\SendTransactionalEmail;
use App\Models\EmailDelivery;
use App\Models\MembershipTerm;
use App\Models\SessionBooking;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use SensitiveParameter;
use Throwable;

class TransactionalEmails
{
    public function __construct(private readonly ResendTemplateMail $mail) {}

    public function verification(User $recipient, #[SensitiveParameter] string $code, int $minutes): bool
    {
        try {
            $record = EmailDelivery::create([
                'event_key' => hash('sha256', (string) Str::uuid()),
                'template' => EmailTemplate::Verification,
                'user_id' => $recipient->id,
            ]);

            return DB::transaction(function () use ($recipient, $code, $minutes, $record): bool {
                $delivery = EmailDelivery::query()->lockForUpdate()->findOrFail($record->id);
                $result = $this->mail->verification($recipient->email, $recipient->name, $code, $minutes, $delivery->event_key);
                $delivery->update([
                    'attempts' => 1,
                    'status' => $result['id'] === null ? 'failed' : 'accepted',
                    'provider_id' => $result['id'],
                    'accepted_at' => $result['id'] === null ? null : now(),
                    'failed_at' => $result['id'] === null ? now() : null,
                    'failure' => $result['error'],
                ]);

                return $result['id'] !== null;
            });
        } catch (Throwable) {
            Log::warning('Verification email could not be recorded.');

            return false;
        }
    }

    public function reset(User $user, #[SensitiveParameter] string $token): void
    {
        if (! $this->mail->passwordRecoveryReady()) {
            Log::warning('Password reset email requires HTTPS and a verified sender with click tracking disabled.');

            return;
        }

        $event = hash_hmac('sha256', 'password-reset|'.$user->id.'|'.$token, config('app.key'));
        $this->enqueue(EmailTemplate::PasswordReset, $user, null, $event, resetToken: $token);
    }

    /** @param array<string, string|int> $context */
    public function enqueue(EmailTemplate $template, User $user, ?int $sourceId = null, string $occurrence = '', array $context = [], #[SensitiveParameter] ?string $resetToken = null): void
    {
        if (! ResendTemplateMail::usesResend(config('mail.default'))) {
            return;
        }

        DB::afterCommit(function () use ($template, $user, $sourceId, $occurrence, $context, $resetToken): void {
            try {
                $group = in_array($template, [EmailTemplate::DigitalReceipt, EmailTemplate::PaymentConfirmed], true)
                    ? 'payment-acknowledgment' : $template->value;
                $eventKey = hash('sha256', implode('|', [$group, $user->id, $sourceId, $occurrence]));
                DB::transaction(function () use ($eventKey, $template, $user, $sourceId, $context, $resetToken): void {
                    $delivery = EmailDelivery::firstOrCreate(['event_key' => $eventKey], [
                        'template' => $template,
                        'user_id' => $user->id,
                        'source_id' => $sourceId,
                        'context' => $context ?: null,
                        'reset_token' => $resetToken,
                    ]);

                    if ($delivery->wasRecentlyCreated) {
                        // Laravel's database queue writes the job on the same PostgreSQL connection.
                        Bus::dispatch((new SendTransactionalEmail($delivery->id))->onConnection('database')
                            ->onQueue($template === EmailTemplate::PasswordReset ? 'email-auth' : 'email')->beforeCommit());
                    }
                });
            } catch (Throwable) {
                Log::warning('Could not queue a transactional email.', ['template' => $template->value]);
            }
        });
    }

    public function membershipActivated(MembershipTerm $term): void
    {
        $this->queueMembership($term, EmailTemplate::MembershipActivated);
    }

    public function membershipExpiring(MembershipTerm $term, int $approvedDaysBefore): void
    {
        if ($approvedDaysBefore > 0 && EmailVariables::daysRemaining($term) === $approvedDaysBefore) {
            $this->queueMembership($term, EmailTemplate::MembershipExpiring, (string) $approvedDaysBefore);
        }
    }

    public function membershipExpired(MembershipTerm $term): void
    {
        $this->queueMembership($term, EmailTemplate::MembershipExpired);
    }

    public function sessionReminder(SessionBooking $booking, string $approvedLabel, string $occurrence): void
    {
        if ($booking->status === 'reserved' && $booking->session->cancelled_at === null && $booking->session->starts_at->gt(now())
            && trim($approvedLabel) !== '' && trim($occurrence) !== '') {
            $this->enqueue(EmailTemplate::SessionReminder, $booking->member->user, $booking->id, $occurrence, ['reminder_label' => $approvedLabel]);
        }
    }

    private function queueMembership(MembershipTerm $term, EmailTemplate $template, string $occurrence = ''): void
    {
        if (ResendTemplateMail::usesResend(config('mail.default')) && EmailVariables::membershipEligible($term, $template)) {
            $user = $term->purchase()->first()?->member->user;
            if ($user !== null) {
                $this->enqueue($template, $user, $term->id, $occurrence);
            }
        }
    }
}
