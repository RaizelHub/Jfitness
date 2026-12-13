<?php

namespace Tests;

use App\Support\DisposableDatabase;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        if ($app->configurationIsCached() || ! DisposableDatabase::configured()) {
            throw new RuntimeException('Use an uncached loopback PostgreSQL connection with a disposable jfitness_test_<12 hex> database.');
        }

        // Historical portal regression tests exercise the retained web workflows explicitly.
        config(['jfitness.legacy_member_web' => true]);

        return $app;
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
