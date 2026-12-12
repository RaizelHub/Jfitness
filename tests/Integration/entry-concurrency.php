<?php

use App\Models\EntryAttempt;
use App\Models\Member;
use App\Models\PaymentMethod;
use App\Models\ServiceOffering;
use App\Models\User;
use App\Services\ConfirmPayment;
use App\Services\FulfillmentPolicy;
use App\Services\GymEntry;
use App\Services\MemberQrCards;
use App\Services\RecordPayment;
use App\Services\RequestOffering;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('testing') || DB::getDriverName() !== 'mysql'
    || ! preg_match('/\Ajfitness_payment_test_[a-f0-9]{12}\z/', DB::connection()->getDatabaseName())
    || FulfillmentPolicy::configured()?->reference !== 'synthetic-test-only'
    || config('entry.mode') !== 'synthetic') {
    fwrite(STDERR, 'Use a disposable jfitness_payment_test_<12 hex> MariaDB or MySQL schema and both synthetic policies.'.PHP_EOL);
    exit(1);
}

if (($argv[1] ?? null) === 'worker') {
    try {
        $actor = User::query()->findOrFail((int) $argv[2]);
        $qr = app(MemberQrCards::class)->card(Member::query()->findOrFail((int) $argv[3]), User::query()->findOrFail((int) $argv[4]));
        if ($qr?->payload === null) {
            throw new RuntimeException('The synthetic card was not issued.');
        }
        echo "scanning\n";
        flush();
        $decision = app(GymEntry::class)->checkIn($actor, 'qr', $qr->payload, $argv[5]);
        echo 'decision='.$decision['decision'].' visit='.$decision['visit_id'].PHP_EOL;
        exit(0);
    } catch (Throwable $error) {
        fwrite(STDERR, $error::class.': '.$error->getMessage().PHP_EOL);
        exit(1);
    }
}

function checkInRace(bool $sameRequest): void
{
    $actor = User::factory()->admin()->create();
    $staff = $sameRequest ? $actor : User::factory()->admin()->create();
    $owner = User::factory()->create();
    $member = $owner->member()->firstOrFail();
    $offer = ServiceOffering::create([
        'name' => 'Synthetic race entitlement', 'type' => 'membership', 'base_price_cents' => 32100,
        'duration' => 4, 'duration_unit' => 'hours', 'entry_privileges' => 'Synthetic access', 'published' => true,
    ]);
    $rules = [[
        'offering_id' => $offer->id, 'service_type' => 'membership',
        'privileges' => 'Synthetic access', 'all_day' => true,
    ]];
    $method = PaymentMethod::firstOrCreate(['channel' => 'cash'], ['name' => 'Synthetic cash', 'active' => true]);
    $purchase = app(RequestOffering::class)->submit($member, $offer, 'base', 32100, 'purchase');
    app(ConfirmPayment::class)->confirm(app(RecordPayment::class)->submit($purchase, $method, $actor), $actor);
    app(MemberQrCards::class)->card($member, $owner);
    $request = (string) Str::uuid();
    $workers = [];

    DB::beginTransaction();

    try {
        Member::query()->lockForUpdate()->findOrFail($member->id);

        foreach ([[$actor, $request], [$staff, $sameRequest ? $request : (string) Str::uuid()]] as [$user, $id]) {
            $worker = new Process([
                PHP_BINARY, __FILE__, 'worker', (string) $user->id, (string) $member->id, (string) $owner->id, $id,
            ], env: ['JFITNESS_ENTRY_RULES' => json_encode($rules, JSON_THROW_ON_ERROR)], timeout: 20);
            $workers[] = $worker;
            $worker->start();

            if (! $worker->waitUntil(fn (string $type, string $output) => str_contains($output, 'scanning'))) {
                throw new RuntimeException('A scanner worker failed to start. '.$worker->getErrorOutput());
            }
        }

        usleep(300000);

        foreach ($workers as $worker) {
            if (! $worker->isRunning()) {
                throw new RuntimeException('A scanner worker did not wait at the locked member.');
            }
        }

        DB::commit();
        $decisions = [];
        $visitIds = [];

        foreach ($workers as $worker) {
            if ($worker->wait() !== 0 || ! preg_match('/decision=(granted|duplicate) visit=([0-9]+)/', $worker->getOutput(), $match)) {
                throw new RuntimeException('A scanner worker failed. '.$worker->getOutput().$worker->getErrorOutput());
            }

            $decisions[] = $match[1];
            $visitIds[] = (int) $match[2];
        }

        $visit = $member->gymVisits()->sole();
        sort($decisions);

        if ($visitIds !== [$visit->id, $visit->id] || $decisions !== ['duplicate', 'granted']
            || EntryAttempt::query()->where('gym_visit_id', $visit->id)->count() !== ($sameRequest ? 1 : 2)) {
            throw new RuntimeException('The race returned unexpected entry decisions.');
        }

        echo ($sameRequest ? 'Same request ID' : 'Different staff and request IDs').": concurrent submissions produced exactly one visit.\n";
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
    checkInRace(true);
    checkInRace(false);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
}
