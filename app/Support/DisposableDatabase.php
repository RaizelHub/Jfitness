<?php

namespace App\Support;

final class DisposableDatabase
{
    public static function configured(): bool
    {
        $database = config('database.connections.pgsql_testing.database');

        return app()->environment('testing')
            && config('database.default') === 'pgsql_testing'
            && config('database.connections.pgsql_testing.host') === '127.0.0.1'
            && is_string($database)
            && preg_match('/\Ajfitness_test_[a-f0-9]{12}\z/', $database) === 1;
    }
}
