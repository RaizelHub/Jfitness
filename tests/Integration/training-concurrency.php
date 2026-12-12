<?php

use App\Models\CoachProfile;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PrepaidPackage;
use App\Models\ScheduledSession;
use App\Models\ServiceOffering;
use App\Models\SessionBooking;
use App\Models\SessionDeduction;
use App\Models\TrainingService;
use App\Models\User;
use App\Services\ConfirmPayment;
use App\Services\FulfillmentPolicy;
use App\Services\RecordPayment;
use App\Services\RequestOffering;
use App\Services\TrainingBookings;
use App\Services\TrainingPolicy;
use App\Support\DisposableDatabase;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! DisposableDatabase::configured() || TrainingPolicy::configured()?->reference !== 'synthetic-test-only'
    || FulfillmentPolicy::configured()?->reference !== 'synthetic-test-only') {
    fwrite(STDERR, "Use a disposable loopback PostgreSQL database and synthetic training and payment policies.\n");
    exit(1);
}

if (in_array($argv[1] ?? null, ['reserve', 'attendance', 'activate'], true)) {
    try {
        $actor = User::findOrFail((int) $argv[2]);
        $target = (int) $argv[3];
        $engine = app(TrainingBookings::class);
        if ($argv[1] === 'reserve') {
            $session = ScheduledSession::findOrFail($target);
            $member = $actor->member()->firstOrFail();
            echo "ready\n";
            flush();
            echo 'accepted='.$engine->reserve($actor, $member, $session)->id.PHP_EOL;
        } elseif ($argv[1] === 'attendance') {
            $booking = SessionBooking::findOrFail($target);
            Date::setTestNow($booking->session->starts_at->addMinute());
            echo "ready\n";
            flush();
            echo 'accepted='.$engine->recordAttendance($actor, $booking, 'attended')->id.PHP_EOL;
        } else {
            $payment = Payment::findOrFail($target);
            echo "ready\n";
            flush();
            echo 'accepted='.app(ConfirmPayment::class)->confirm($payment, $actor)->id.PHP_EOL;
        }
    } catch (ValidationException) {
        echo "blocked\n";
    }
    exit(0);
}

/** @param list<array{string, int, int}> $jobs
 * @return list<string>
 */
function trainingRace(Closure $lock, array $jobs): array
{
    $workers = [];
    DB::beginTransaction();
    try {
        $lock();
        foreach ($jobs as [$action, $actor, $target]) {
            $worker = new Process([PHP_BINARY, __FILE__, $action, (string) $actor, (string) $target], timeout: 30);
            $workers[] = $worker;
            $worker->start();
            if (! $worker->waitUntil(fn (string $type, string $output) => str_contains($output, 'ready'))) {
                throw new RuntimeException('A training worker failed before the transaction. '.$worker->getErrorOutput());
            }
        }
        usleep(300000);
        foreach ($workers as $worker) {
            if (! $worker->isRunning()) {
                throw new RuntimeException('A worker did not wait for the locked record.');
            }
        }
        DB::commit();
        $outputs = [];
        foreach ($workers as $worker) {
            if ($worker->wait() !== 0 || ! preg_match('/(?:accepted=\d+|blocked)/', $worker->getOutput(), $match)) {
                throw new RuntimeException('A training worker failed. '.$worker->getErrorOutput());
            }
            $outputs[] = $match[0];
        }

        return $outputs;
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
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();
    $service = TrainingService::create(['name' => 'Synthetic race '.Str::random(8), 'kind' => 'group', 'active' => true]);
    $coach = CoachProfile::create(['name' => 'Synthetic coach', 'active' => true,
        'availability' => array_map(fn ($day) => ['day' => $day, 'opens' => '00:00', 'closes' => '24:00'], range(1, 7))]);
    $coach->services()->attach($service);
    $offering = ServiceOffering::create(['type' => 'training_package', 'name' => 'Synthetic training package',
        'base_price_cents' => 12300, 'duration' => 2, 'duration_unit' => 'days', 'entry_privileges' => '', 'published' => true]);
    $package = PrepaidPackage::create(['service_offering_id' => $offering->id, 'credits' => 1]);
    $package->services()->attach($service);
    $method = PaymentMethod::firstOrCreate(['channel' => 'cash'], ['name' => 'Synthetic cash', 'active' => true]);
    $buyer = User::factory()->create();
    $purchase = app(RequestOffering::class)->submit($buyer->member, $offering, 'base', 12300, 'purchase');
    $payment = app(RecordPayment::class)->submit($purchase, $method, $admin);
    $output = trainingRace(fn () => $buyer->member()->lockForUpdate()->firstOrFail(),
        [['activate', $admin->id, $payment->id], ['activate', $otherAdmin->id, $payment->id]]);
    $receipt = $payment->receipt()->sole();
    if ($output !== ['accepted='.$receipt->id, 'accepted='.$receipt->id] || $buyer->member->prepaidPackages()->sole()->credits_remaining !== 1) {
        throw new RuntimeException('The concurrent package confirmations produced an unexpected result.');
    }
    echo "Package confirmation race: one prepaid balance and one receipt.\n";

    $owners = User::factory()->count(3)->create();
    foreach ($owners as $owner) {
        $purchase = app(RequestOffering::class)->submit($owner->member, $offering, 'base', 12300, 'purchase');
        app(ConfirmPayment::class)->confirm(app(RecordPayment::class)->submit($purchase, $method, $admin), $admin);
    }
    $createSession = fn (int $hour) => ScheduledSession::create(['coach_profile_id' => $coach->id, 'training_service_id' => $service->id,
        'title' => 'Synthetic reservation race', 'starts_at' => now()->addHours($hour), 'ends_at' => now()->addHours($hour + 1),
        'open' => true, 'venue' => 'Synthetic room', 'fee_cents' => 10000, 'capacity' => 1]);
    $first = $createSession(2);
    $output = trainingRace(fn () => ScheduledSession::query()->lockForUpdate()->findOrFail($first->id),
        [['reserve', $owners[0]->id, $first->id], ['reserve', $owners[1]->id, $first->id]]);
    $booking = $first->bookings()->sole();
    if (! in_array('blocked', $output, true) || ! in_array('accepted='.$booking->id, $output, true)
        || $booking->package->credits_remaining !== 1) {
        throw new RuntimeException('The final-slot race persisted an unexpected result.');
    }
    echo "Final-slot race: one reservation, unchanged prepaid balance.\n";

    $second = $createSession(4);
    $third = $createSession(6);
    $memberId = $owners[2]->member->id;
    $output = trainingRace(fn () => $owners[2]->member()->lockForUpdate()->firstOrFail(),
        [['reserve', $owners[2]->id, $second->id], ['reserve', $owners[2]->id, $third->id]]);
    $held = SessionBooking::query()->where('member_id', $memberId)->sole();
    if (! in_array('blocked', $output, true) || ! in_array('accepted='.$held->id, $output, true)
        || $held->package->credits_remaining !== 1) {
        throw new RuntimeException('The last-credit race persisted an unexpected result.');
    }
    echo "Last-credit race across different sessions: one hold, unchanged prepaid balance.\n";

    $output = trainingRace(fn () => $booking->member()->lockForUpdate()->firstOrFail(),
        [['attendance', $admin->id, $booking->id], ['attendance', $otherAdmin->id, $booking->id]]);
    $attendance = $booking->attendance()->sole();
    if ($output !== ['accepted='.$attendance->id, 'accepted='.$attendance->id] || $booking->package()->firstOrFail()->credits_remaining !== 0
        || SessionDeduction::query()->where('attendance_outcome_id', $attendance->id)->count() !== 1) {
        throw new RuntimeException('The attendance race persisted an unexpected result.');
    }
    echo "Attendance race: both workers returned the same outcome, one deduction.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
}
