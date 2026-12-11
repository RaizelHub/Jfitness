<?php

use App\Models\Member;
use App\Models\MembershipTerm;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Receipt;
use App\Models\ServiceOffering;
use App\Models\User;
use App\Services\ConfirmPayment;
use App\Services\FulfillmentPolicy;
use App\Services\RecordPayment;
use App\Services\RequestOffering;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('testing') || DB::getDriverName() !== 'mysql'
    || ! preg_match('/\Ajfitness_payment_test_[a-f0-9]{12}\z/', DB::connection()->getDatabaseName())
    || FulfillmentPolicy::configured()?->reference !== 'synthetic-test-only') {
    fwrite(STDERR, 'Use a disposable jfitness_payment_test_<12 hex> MariaDB or MySQL schema with the synthetic testing policy.'.PHP_EOL);
    exit(1);
}

if (($argv[1] ?? null) === 'worker') {
    try {
        $payment = Payment::query()->findOrFail((int) $argv[2]);
        $verifier = User::query()->findOrFail((int) $argv[3]);
        echo "confirming\n";
        flush();
        $receipt = app(ConfirmPayment::class)->confirm($payment, $verifier);
        echo 'receipt='.$receipt->id.PHP_EOL;
        exit(0);
    } catch (Throwable $error) {
        fwrite(STDERR, $error::class.': '.$error->getMessage().PHP_EOL);
        exit(1);
    }
}

function verifyRace(bool $renewal): void
{
    $offering = ServiceOffering::create([
        'type' => 'membership',
        'name' => 'Synthetic concurrency plan',
        'base_price_cents' => 43217,
        'duration' => 2,
        'duration_unit' => 'days',
        'entry_privileges' => 'Synthetic terms',
        'published' => true,
    ]);
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();
    $member = User::factory()->create()->member;
    $method = PaymentMethod::firstOrCreate(['channel' => 'cash'], ['name' => 'Synthetic cash', 'active' => true]);
    $prior = null;

    if ($renewal) {
        $initial = app(RequestOffering::class)->submit($member, $offering, 'base', 43217, 'purchase');
        $payment = app(RecordPayment::class)->submit($initial, $method, $admin);
        app(ConfirmPayment::class)->confirm($payment, $admin);
        $prior = $member->terms()->sole();
    }

    $purchase = app(RequestOffering::class)->submit($member, $offering, 'base', 43217, $renewal ? 'renewal' : 'purchase');
    $payment = app(RecordPayment::class)->submit($purchase, $method, $admin);
    $workers = [];
    DB::beginTransaction();

    try {
        Member::query()->lockForUpdate()->findOrFail($member->id);

        foreach ([$admin, $otherAdmin] as $actor) {
            $worker = new Process([PHP_BINARY, __FILE__, 'worker', (string) $payment->id, (string) $actor->id], timeout: 20);
            $workers[] = $worker;
            $worker->start();
            $waiting = $worker->waitUntil(fn (string $type, string $output) => str_contains($output, 'confirming'));

            if (! $waiting) {
                throw new RuntimeException('A confirmation worker failed to reach the transaction. '.$worker->getErrorOutput());
            }
        }

        usleep(300000);

        foreach ($workers as $worker) {
            if (! $worker->isRunning()) {
                throw new RuntimeException('A confirmation did not wait for the locked member row.');
            }
        }

        DB::commit();
        $receipt = null;

        foreach ($workers as $worker) {
            if ($worker->wait() !== 0 || ! preg_match('/receipt=([0-9]+)/', $worker->getOutput(), $match)) {
                throw new RuntimeException('A confirmation worker failed. '.$worker->getErrorOutput());
            }

            if ($receipt !== null && $receipt !== $match[1]) {
                throw new RuntimeException('Concurrent confirmations returned different receipts.');
            }

            $receipt = $match[1];
        }

        $persisted = Receipt::query()->where('purchase_request_id', $purchase->id)->sole();
        $term = MembershipTerm::query()->where('purchase_request_id', $purchase->id)->sole();
        $historyCount = DB::table('payment_status_history')->where('payment_id', $payment->id)->where('status', 'confirmed')->count();

        if ($persisted->id !== (int) $receipt || $persisted->amount_cents !== 43217
            || $payment->fresh()->status !== 'confirmed' || $purchase->fresh()->status !== 'paid'
            || $historyCount !== 1 || $member->terms()->count() !== ($renewal ? 2 : 1)
            || ($prior !== null && ! $term->starts_at->eq($prior->expires_at))) {
            throw new RuntimeException('The race persisted an unexpected receipt, term or payment history.');
        }

        echo ($renewal ? 'Renewal' : 'Initial purchase').": two blocked workers returned the same receipt and created one term.\n";
    } finally {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }

        foreach ($workers as $worker) {
            $worker->stop();
        }
    }
}

try {
    verifyRace(false);
    verifyRace(true);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
}
