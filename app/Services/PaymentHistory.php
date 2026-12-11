<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PaymentHistory
{
    public static function record(Payment $payment, User $actor, ?string $reason = null): void
    {
        DB::table('payment_status_history')->insert([
            'payment_id' => $payment->id,
            'actor_id' => $actor->id,
            'status' => $payment->status,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }
}
