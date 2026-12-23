<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;

class AutoMigrate
{
    private static bool $ran = false;

    /**
     * Execute callback; if tables do not exist yet (fresh cloud DB),
     * automatically run migrations + seeder once and retry.
     */
    public static function run(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (QueryException $e) {
            if (! self::$ran && str_contains(strtolower($e->getMessage()), 'schedules')) {
                self::$ran = true;
                Artisan::call('migrate', ['--force' => true]);
                Artisan::call('db:seed', ['--force' => true]);

                return $callback();
            }

            throw $e;
        }
    }

    public static function ensureUsersTable(): void
    {
        if (self::$ran) {
            return;
        }

        try {
            \App\Models\User::query()->limit(1)->exists();
        } catch (QueryException) {
            self::$ran = true;
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--force' => true]);
        }
    }
}
