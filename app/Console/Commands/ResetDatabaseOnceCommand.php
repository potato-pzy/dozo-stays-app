<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Database\Seeders\BaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Wipe the database once per token: drop every table, rebuild the schema and
 * seed only the base data. The token is stored after the reset, so a host
 * that restarts the app with the same token set does not wipe again.
 */
class ResetDatabaseOnceCommand extends Command
{
    protected $signature = 'app:reset-database-once {token : Any value; a new value allows a new reset}';

    protected $description = 'Wipe all data and reseed the base data, once per token';

    private const MARKER = 'database_reset_token';

    public function handle(): int
    {
        $token = (string) $this->argument('token');

        if ($token === '') {
            $this->error('A token is required.');

            return self::FAILURE;
        }

        if ($this->alreadyResetWith($token)) {
            $this->info('Database was already reset with this token; nothing to do.');

            return self::SUCCESS;
        }

        $this->warn('Wiping all data and rebuilding the schema.');

        // Production blocks migrate:fresh and the db:wipe it runs
        // (DB::prohibitDestructiveCommands). This command is the deliberate,
        // one-time exception.
        DB::prohibitDestructiveCommands(false);

        if ($this->call('migrate:fresh', ['--force' => true]) !== self::SUCCESS) {
            $this->error('The wipe failed; nothing was recorded, so the next start retries.');

            return self::FAILURE;
        }

        if ($this->call('db:seed', ['--class' => BaseSeeder::class, '--force' => true]) !== self::SUCCESS) {
            $this->error('Seeding the base data failed.');

            return self::FAILURE;
        }

        Setting::set(self::MARKER, $token);
        $this->info('Database reset; base data seeded.');

        return self::SUCCESS;
    }

    private function alreadyResetWith(string $token): bool
    {
        try {
            return Schema::hasTable('settings') && Setting::get(self::MARKER) === $token;
        } catch (Throwable) {
            return false;
        }
    }
}
