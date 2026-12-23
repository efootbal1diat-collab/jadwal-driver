<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;

class AutoMigrate
{
    private static bool $ran = false;

    public static function run(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (QueryException $e) {
            $msg = strtolower($e->getMessage());
            $isMissingTable = str_contains($msg, '42p01')
                || str_contains($msg, 'does not exist')
                || str_contains($msg, 'no such table');

            if (! self::$ran && $isMissingTable) {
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
