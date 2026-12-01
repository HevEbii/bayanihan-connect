<?php

namespace App\Console\Commands;

use App\Models\Program;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Loads the synthetic demo data (programs, beneficiaries, donations, volunteers and one account per role) on a live
 * site for a demonstration. Unlike local seeding, the demo accounts get a password chosen on the host, never "password".
 * It only runs on a site with no programs yet, so it never mixes with or overwrites real records.
 */
class DemoDataCommand extends Command
{
    protected $signature = 'bayanihan:demo-data
                            {--password= : Password for every demo account (default: DEMO_PASSWORD)}';

    protected $description = 'Load the synthetic demo data on a live site, with demo accounts protected by a chosen password.';

    public function handle(): int
    {
        if (Program::exists() || User::where('email', 'like', '%@bayanihan.test')->exists()) {
            $this->info('Demo data is already loaded or the site already has programs. Nothing was changed.');

            return self::SUCCESS;
        }

        $password = $this->option('password') ?: config('bayanihan.demo_password');
        if (! $password && $this->input->isInteractive()) {
            $password = $this->secret('Password for the demo accounts (at least 8 characters)');
        }

        $validator = Validator::make(['password' => $password], [
            'password' => ['required', 'not_in:password', Password::min(8)],
        ], [
            'password.required' => 'Set DEMO_PASSWORD (or pass --password) before loading demo data.',
            'password.not_in' => 'Choose a password other than "password" for a live site.',
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        DatabaseSeeder::$demoPassword = $password;
        DB::transaction(fn () => $this->laravel->make(DatabaseSeeder::class)->setContainer($this->laravel)->__invoke());

        $this->info('Demo data loaded. Demo accounts (all use the chosen password):');
        foreach (User::where('email', 'like', '%@bayanihan.test')->orderBy('id')->get() as $user) {
            $this->line("  {$user->email}  ({$user->roleLabel()})");
        }

        return self::SUCCESS;
    }
}
