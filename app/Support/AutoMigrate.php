<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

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
                self::ensureSchema();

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
            User::query()->limit(1)->exists();
        } catch (QueryException) {
            self::ensureSchema();
        }
    }

    public static function ensureSchema(): void
    {
        if (self::$ran) {
            return;
        }
        self::$ran = true;

        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('schedules')) {
            Schema::create('schedules', function (Blueprint $table) {
                $table->id();
                $table->date('schedule_date')->index();
                $table->string('image_path')->nullable();
                $table->longText('image_data')->nullable();
                $table->string('image_mime', 50)->nullable();
                $table->unsignedInteger('image_size')->nullable();
                $table->string('label', 120)->nullable();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@jadwal.test')],
            [
                'name' => 'Admin',
                'password' => Hash::make(env('ADMIN_PASSWORD', 'admin123')),
            ]
        );
    }
}
