<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Seeds the single administrator account (Tim J4U). No doctor or demo user is
 * created — production has exactly one login.
 *
 * Credentials come from config/admin.php (ADMIN_NAME, ADMIN_EMAIL,
 * ADMIN_PASSWORD). When ADMIN_PASSWORD is empty a random password is generated
 * on first creation and printed once. Re-running the seeder never resets an
 * existing password unless ADMIN_PASSWORD is explicitly set.
 *
 * Idempotent — re-running updates the same admin instead of duplicating it.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('admin.email');
        $configuredPassword = config('admin.password');

        $admin = User::firstOrNew(['email' => $email]);
        $isNew = ! $admin->exists;

        $admin->name = (string) config('admin.name');
        $admin->role = UserRole::J4U;
        $admin->email_verified_at = Carbon::now();

        $plainPassword = null;

        if ($isNew || filled($configuredPassword)) {
            $plainPassword = filled($configuredPassword)
                ? (string) $configuredPassword
                : Str::password(20);

            $admin->password = $plainPassword;
        }

        $admin->save();

        if ($isNew && ! filled($configuredPassword)) {
            $this->command->warn('Admin password (generated, simpan sekarang): '.$plainPassword);
        }
    }
}
