<?php

use App\Enums\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

it('wipes the database once per token, then seeds only the base data', function () {
    // migrate:fresh cannot run inside the test transaction; count calls instead.
    $wipes = 0;
    Artisan::command('migrate:fresh {--force}', function () use (&$wipes) {
        $wipes++;
    });

    $this->artisan('app:reset-database-once', ['token' => 'first'])->assertSuccessful();

    expect($wipes)->toBe(1)
        ->and(Setting::get('database_reset_token'))->toBe('first')
        ->and(Setting::get('site_name'))->toBe('Dozo Stays')
        ->and(User::query()->where('email', 'arjun@openkos.com')->first()?->hasRole(Role::Owner->value))->toBeTrue()
        ->and(User::query()->where('email', 'demo.tenant@openkos.com')->exists())->toBeFalse();

    // An app restart with the same token leaves new data alone.
    $this->artisan('app:reset-database-once', ['token' => 'first'])->assertSuccessful();
    expect($wipes)->toBe(1);

    // A new token allows a new reset.
    $this->artisan('app:reset-database-once', ['token' => 'second'])->assertSuccessful();
    expect($wipes)->toBe(2);
});

it('records nothing when the wipe fails, so the next start retries', function () {
    Artisan::command('migrate:fresh {--force}', fn () => 1);

    $this->artisan('app:reset-database-once', ['token' => 'first'])->assertFailed();

    expect(Setting::get('database_reset_token'))->toBeNull();
});

it('is allowed to wipe even where destructive commands are prohibited', function () {
    DB::prohibitDestructiveCommands();
    $wipes = 0;
    Artisan::command('migrate:fresh {--force}', function () use (&$wipes) {
        $wipes++;
    });

    $this->artisan('app:reset-database-once', ['token' => 'first'])->assertSuccessful();

    expect($wipes)->toBe(1);
});
