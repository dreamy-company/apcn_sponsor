<?php

namespace Tests\Feature;

use App\Enums\DealStatus;
use App\Enums\MaterialStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Deal;
use App\Models\DealAsset;
use App\Models\Item;
use App\Models\MaterialDeadline;
use App\Models\Package;
use App\Models\PaymentTerm;
use App\Models\Setting;
use App\Models\Sponsor;
use App\Models\User;
use Database\Seeders\Local\DealSeeder;
use Database\Seeders\Local\LocalSeeder;
use Database\Seeders\Local\LocalUserSeeder;
use Database\Seeders\Local\SettingSeeder;
use Database\Seeders\Local\SponsorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class LocalSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_it_fills_every_application_table(): void
    {
        $this->seedLocal();

        $this->assertSame(SettingSeeder::ACCESS_CODE, Setting::get('public_access_code'));
        $this->assertSame(SettingSeeder::REPORT_TOKEN, Setting::get('report_public_token'));

        $this->assertSame(count(LocalUserSeeder::ADMINS), User::admins()->count());
        $this->assertSame(count(LocalUserSeeder::DOCTORS), User::doctors()->count());
        $this->assertSame(count(SponsorSeeder::SPONSORS), Sponsor::count());
        $this->assertGreaterThan(0, Item::count());
        $this->assertSame(7, Package::count());
        $this->assertGreaterThan(0, DB::table('package_item')->count());

        $plans = DealSeeder::deals();
        $this->assertSame(count($plans), Deal::count());
        $this->assertSame(
            count(array_filter($plans, fn (array $plan): bool => $plan['finalize'])),
            Deal::where('status', DealStatus::Finalized)->count(),
        );
        $this->assertTrue(Deal::whereNull('package_id')->exists(), 'A custom-only deal is seeded.');
        $this->assertTrue(Deal::where('deal_number', 'like', 'J4U-%-0001')->exists());
        $this->assertGreaterThan(0, DB::table('deal_items')->where('is_addon', true)->count());

        $this->assertTrue(PaymentTerm::where('status', PaymentStatus::Paid)->whereNotNull('proof_path')->exists());
        $this->assertTrue(
            PaymentTerm::where('status', PaymentStatus::Pending)->where('due_date', '<', now()->toDateString())->exists(),
            'An overdue unpaid term is seeded.',
        );

        $this->assertTrue(MaterialDeadline::where('status', MaterialStatus::Received)->whereNotNull('received_at')->exists());
        $this->assertTrue(MaterialDeadline::where('status', MaterialStatus::Pending)->where('due_date', '<', now()->toDateString())->exists());
        $this->assertTrue(MaterialDeadline::whereNull('due_date')->exists());
        $this->assertSame(0, MaterialDeadline::whereHas('deal', fn ($q) => $q->where('status', DealStatus::Draft))->count());

        $this->assertSame(10, DealAsset::count());
        foreach (DealAsset::all() as $asset) {
            Storage::disk('local')->assertExists($asset->path);
        }
        foreach (PaymentTerm::whereNotNull('proof_path')->get() as $term) {
            Storage::disk('local')->assertExists((string) $term->proof_path);
        }

        $admin = User::where('email', LocalUserSeeder::ADMIN_EMAIL)->sole();
        $this->assertGreaterThan(0, ActivityLog::count());
        $this->assertSame(0, ActivityLog::where('user_id', '!=', $admin->id)->orWhereNull('user_id')->count(), 'History is attributed to the admin.');
        $this->assertFalse(Auth::check(), 'The seeder must not leave a user logged in.');
    }

    public function test_every_j4u_login_uses_password_and_doctors_cannot_log_in(): void
    {
        $this->seedLocal();

        foreach (LocalUserSeeder::ADMINS as $admin) {
            $user = User::where('email', $admin['email'])->sole();
            $this->assertSame(UserRole::J4U, $user->role);
            $this->assertTrue(Hash::check('password', $user->password));
        }

        $this->assertSame(0, User::doctors()->whereNotNull('password')->count());
        $this->assertSame(0, User::doctors()->whereNotNull('email')->count());

        $this->post(route('login.store'), ['email' => 'rina@j4u.test', 'password' => 'password']);
        $this->assertAuthenticated();
    }

    public function test_reseeding_does_not_duplicate_anything(): void
    {
        $this->seedLocal();

        $counts = $this->tableCounts();

        $this->seedLocal();

        $this->assertSame($counts, $this->tableCounts());
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        try {
            $this->artisan('db:seed', ['--class' => LocalSeeder::class, '--force' => true])->run();
            $this->fail('LocalSeeder ran in production.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('must not run in production', $e->getMessage());
        }

        $this->assertSame(0, User::count());
    }

    /**
     * @return array<string, int>
     */
    private function tableCounts(): array
    {
        $tables = ['users', 'settings', 'sponsors', 'items', 'packages', 'package_item', 'deals', 'deal_items',
            'payment_terms', 'material_deadlines', 'deal_assets', 'activity_logs'];

        return collect($tables)->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()])->all();
    }

    private function seedLocal(): void
    {
        $this->artisan('db:seed', ['--class' => LocalSeeder::class])->assertSuccessful();
    }
}
