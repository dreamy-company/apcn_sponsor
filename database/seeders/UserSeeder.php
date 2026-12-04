<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Seeds the single administrator account (Tim J4U). No doctor or demo user is
 * created — production has exactly one login.
 *
 * Credentials come from config/admin.php (ADMIN_NAME, ADMIN_EMAIL,
 * ADMIN_PASSWORD). When ADMIN_PASSWORD is empty the password is `password` on
 * first creation — change it after the first login. Re-running the seeder
 * never resets an existing password unless ADMIN_PASSWORD is explicitly set.
 *
 * Idempotent — re-running updates the same admin instead of duplicating it.
 */
class UserSeeder extends Seeder
{
    public const DEFAULT_PASSWORD = 'password';

    public function run(): void
    {
        $email = (string) config('admin.email');
        $configuredPassword = config('admin.password');

        $admin = User::firstOrNew(['email' => $email]);
        $isNew = ! $admin->exists;

        $admin->name = (string) config('admin.name');
        $admin->role = UserRole::J4U;
        $admin->email_verified_at = Carbon::now();

        if ($isNew || filled($configuredPassword)) {
            $admin->password = filled($configuredPassword)
                ? (string) $configuredPassword
                : self::DEFAULT_PASSWORD;
        }

        $admin->save();
    }
}
