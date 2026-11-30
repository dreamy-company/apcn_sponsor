<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Deal;
use App\Models\Item;
use App\Models\Package;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seeder_creates_only_the_j4u_admin_user_with_default_password(): void
    {
        config([
            'admin.name' => 'Prod Admin',
            'admin.email' => 'prod-admin@apcn.test',
            'admin.password' => null,
        ]);

        $this->seed(AdminSeeder::class);

        $this->assertSame(1, User::count());

        $admin = User::firstOrFail();
        $this->assertSame('Prod Admin', $admin->name);
        $this->assertSame('prod-admin@apcn.test', $admin->email);
        $this->assertSame(UserRole::J4U, $admin->role);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue(Hash::check('password123', $admin->password));

        $this->assertSame(0, User::doctors()->count());
        $this->assertSame(0, Deal::count());
        $this->assertSame(0, Item::count());
        $this->assertSame(0, Package::count());
    }
}
