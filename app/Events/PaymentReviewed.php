<?php

namespace App\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class PaymentReviewed implements ShouldDispatchAfterCommit
{
    public function __construct(public int $paymentId) {}
}
