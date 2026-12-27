<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use LogicException;

abstract class TestCase extends BaseTestCase
{
    use DatabaseTransactions {
        beginDatabaseTransaction as private startTransaction;
    }

    private static bool $migrated = false;

    public function beginDatabaseTransaction(): void
    {
        if (! app()->environment('testing') || DB::connection()->getDatabaseName() !== 'arsenal_test'
            || (int) DB::connection()->getConfig('port') !== 5439) {
            throw new LogicException('The isolated PostgreSQL test service is required.');
        }

        if (! self::$migrated) {
            $this->artisan('migrate')->assertSuccessful();
            self::$migrated = true;
        }

        $this->startTransaction();
        $this->withoutVite();
    }
}
