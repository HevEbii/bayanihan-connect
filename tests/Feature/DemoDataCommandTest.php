<?php

namespace Tests\Feature;

use App\Models\Beneficiary;
use App\Models\Program;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoDataCommandTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /** Starts every test from a brand-new, empty live site (the shared test database holds demo data). */
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['audit_logs', 'messages', 'volunteer_assignments', 'distribution_funding', 'beneficiary_distribution',
            'distributions', 'donations', 'activities', 'beneficiaries', 'volunteers', 'donors', 'programs', 'users', 'units'] as $table) {
            DB::table($table)->delete();
        }
    }

    protected function tearDown(): void
    {
        DatabaseSeeder::$demoPassword = 'password';
        parent::tearDown();
    }

    public function test_it_requires_a_password(): void
    {
        config(['bayanihan.demo_password' => null]);

        $this->artisan('bayanihan:demo-data', ['--no-interaction' => true])->assertFailed();
        $this->assertSame(0, Program::count());
    }

    public function test_it_refuses_the_local_demo_password(): void
    {
        $this->artisan('bayanihan:demo-data', ['--password' => 'password'])->assertFailed();
        $this->assertSame(0, User::count());
    }

    public function test_it_loads_demo_data_with_the_chosen_password(): void
    {
        config(['bayanihan.demo_password' => 'Demo-Pass-2026']);

        $this->artisan('bayanihan:demo-data')->assertSuccessful();

        $this->assertGreaterThan(0, Program::count());
        $this->assertGreaterThan(0, Beneficiary::count());
        $coordinator = User::where('email', 'coordinator@bayanihan.test')->firstOrFail();
        $this->assertTrue(Hash::check('Demo-Pass-2026', $coordinator->password));
        $this->assertFalse(Hash::check('password', $coordinator->password));
    }

    public function test_it_never_touches_a_site_that_already_has_programs(): void
    {
        $this->artisan('bayanihan:demo-data', ['--password' => 'Demo-Pass-2026'])->assertSuccessful();
        $programs = Program::count();

        $this->artisan('bayanihan:demo-data', ['--password' => 'Another-Pass-1'])->assertSuccessful();

        $this->assertSame($programs, Program::count());
        $this->assertTrue(Hash::check('Demo-Pass-2026', User::where('email', 'admin@bayanihan.test')->value('password')));
    }
}
