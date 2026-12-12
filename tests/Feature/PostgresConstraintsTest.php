<?php

use App\Models\ServiceOffering;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('stores exact centavos and enforces amount and duration ranges after a savepoint rollback', function (): void {
    $offering = ServiceOffering::create([
        'name' => 'Synthetic PostgreSQL plan',
        'type' => 'membership',
        'base_price_cents' => 4294967301,
        'duration' => 65535,
        'duration_unit' => 'hours',
        'entry_privileges' => 'Synthetic PostgreSQL access',
    ]);

    foreach ([['base_price_cents' => -1], ['duration' => 65536]] as $invalid) {
        expect(fn () => DB::transaction(fn () => $offering->newQuery()->whereKey($offering->id)->update($invalid)))
            ->toThrow(QueryException::class);
    }

    expect($offering->refresh())
        ->base_price_cents->toBe(4294967301)
        ->duration->toBe(65535);
});
