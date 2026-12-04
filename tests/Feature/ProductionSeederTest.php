<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Deal;
use App\Models\Item;
use App\Models\Package;
use App\Models\Setting;
use App\Models\Sponsor;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ProductionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seed_creates_only_the_admin(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'admin.email' => 'owner@apcn.test',
            'admin.password' => 's3cret-pass',
        ]);

        $this->seedApp(DatabaseSeeder::class);

        $this->assertSame(1, User::count());

        $admin = User::firstOrFail();

        $this->assertSame('owner@apcn.test', $admin->email);
        $this->assertSame(UserRole::J4U, $admin->role);
        $this->assertTrue(Hash::check('s3cret-pass', $admin->password));

        $this->assertSame(0, User::doctors()->count());
        $this->assertSame(0, Deal::count());
        $this->assertGreaterThan(0, Item::count());
        $this->assertSame(7, Package::count());
        $this->assertSame(0, Setting::count());
    }

    public function test_production_seeder_seeds_only_the_admin_and_catalog(): void
    {
        config([
            'admin.email' => 'owner@apcn.test',
            'admin.password' => null,
            'admin.seed_demo_data' => true,
        ]);

        $this->seedApp(ProductionSeeder::class);
        $this->seedApp(ProductionSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('password', User::firstOrFail()->password));
        $this->assertSame(0, User::doctors()->count());
        $this->assertGreaterThan(0, Item::count());
        $this->assertSame(7, Package::count());
        $this->assertSame(0, Deal::count());
        $this->assertSame(0, Sponsor::count());
        $this->assertSame(0, Setting::count());
    }

    public function test_demo_data_is_seeded_outside_production(): void
    {
        config([
            'admin.email' => 'admin@apcn.test',
            'admin.password' => 's3cret-pass',
            'admin.seed_demo_data' => true,
        ]);

        $this->seedApp(DatabaseSeeder::class);

        $this->assertSame(3, User::count());
        $this->assertSame(2, User::doctors()->count());
        $this->assertSame(1, Deal::count());
    }

    public function test_demo_data_can_be_disabled(): void
    {
        config([
            'admin.email' => 'admin@apcn.test',
            'admin.password' => 's3cret-pass',
            'admin.seed_demo_data' => false,
        ]);

        $this->seedApp(DatabaseSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertSame(0, Deal::count());
    }

    public function test_password_defaults_to_password_when_not_configured(): void
    {
        config([
            'admin.email' => 'admin@apcn.test',
            'admin.password' => null,
        ]);

        $this->seedApp(UserSeeder::class);

        $admin = User::firstOrFail();

        $this->assertTrue(Hash::check('password', $admin->password));
    }

    public function test_reseeding_does_not_reset_an_existing_password(): void
    {
        config([
            'admin.email' => 'admin@apcn.test',
            'admin.password' => 'first-password',
        ]);

        $this->seedApp(UserSeeder::class);

        config(['admin.password' => null]);

        $this->seedApp(UserSeeder::class);

        $admin = User::firstOrFail();

        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('first-password', $admin->password));
    }

    public function test_report_token_is_not_rotated_on_reseed(): void
    {
        config([
            'admin.email' => 'admin@apcn.test',
            'admin.password' => 's3cret-pass',
        ]);

        $this->seedApp(DatabaseSeeder::class);

        $token = Setting::query()->where('key', 'report_public_token')->value('value');

        $this->seedApp(DatabaseSeeder::class);

        $this->assertSame(
            $token,
            Setting::query()->where('key', 'report_public_token')->value('value')
        );
    }

    /**
     * Run the seeder through Artisan with --force so it works in production too.
     *
     * @param  class-string<Seeder>  $class
     */
    private function seedApp(string $class): void
    {
        $this->artisan('db:seed', ['--class' => $class, '--force' => true])
            ->assertExitCode(0);
    }
}
