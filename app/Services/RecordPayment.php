<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class RecordPayment
{
    public function submit(PurchaseRequest $purchase, PaymentMethod $method, User $actor, ?string $reference = null, ?UploadedFile $evidence = null): Payment
    {
        $cash = $actor->role === UserRole::Admin;
        abort_unless($cash || $actor->id === $purchase->member->user_id, 403);

        $disk = Storage::disk('payment_evidence');
        $path = null;

        try {
            if ($evidence !== null) {
                $path = $disk->putFile('submissions', $evidence);

                if ($path === false) {
                    throw ValidationException::withMessages(['evidence' => 'The evidence could not be stored. Try again.']);
                }
            }

            return DB::transaction(function () use ($purchase, $method, $actor, $cash, $reference, $path, $evidence): Payment {
                $member = Member::query()->lockForUpdate()->findOrFail($purchase->member_id);
                $request = PurchaseRequest::query()->lockForUpdate()->findOrFail($purchase->id);
                $channel = PaymentMethod::query()->lockForUpdate()->findOrFail($method->id);

                abort_if($member->archived_at !== null, 403);

                if ($request->status !== 'pending_payment' || $request->payments()->where('status', 'pending')->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['payment_method_id' => 'This request is paid or already has a payment under review.']);
                }

                if (! $channel->active || ($cash !== ($channel->channel === 'cash'))) {
                    throw ValidationException::withMessages(['payment_method_id' => 'This method is unavailable for this submission.']);
                }

                if ($channel->requires_reference && blank($reference)) {
                    throw ValidationException::withMessages(['reference' => 'Enter the payment reference.']);
                }

                if ($channel->requires_evidence && $path === null) {
                    throw ValidationException::withMessages(['evidence' => 'Attach payment evidence.']);
                }

                $record = new Payment;
                $record->forceFill([
                    'payment_method_id' => $channel->id,
                    'submitted_by' => $actor->id,
                    'status' => 'pending',
                    'amount_cents' => $request->total_cents,
                    'reference' => $reference,
                    'reference_key' => $channel->unique_reference && filled($reference)
                        ? hash('sha256', strtoupper(str_replace(' ', '', (string) $reference))) : null,
                    'method_snapshot' => $channel->only(['channel', 'name']),
                    'evidence_path' => $path,
                    'evidence_mime' => $evidence?->getMimeType(),
                ]);
                $request->payments()->save($record);
                PaymentHistory::record($record, $actor);

                return $record;
            }, attempts: 3);
        } catch (Throwable $exception) {
            if (is_string($path)) {
                $disk->delete($path);
            }

            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['reference' => 'This reference has already been recorded for this payment method.']);
            }

            throw $exception;
        }
    }
}
