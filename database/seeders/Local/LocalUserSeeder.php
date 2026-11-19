<?php

namespace Database\Seeders\Local;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\ContactInfo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * users: J4U logins (password "password") and non-login doctors.
 *
 * Doctors never log in (Fortify rejects every role but j4u), so they get no
 * email or password — open their portal at /d/{public_token} with the access
 * code from SettingSeeder.
 */
class LocalUserSeeder extends Seeder
{
    public const PASSWORD = 'password';

    public const ADMIN_EMAIL = 'admin@gmail.com';

    /** @var list<array{name: string, email: string}> */
    public const ADMINS = [
        ['name' => 'Admin', 'email' => self::ADMIN_EMAIL],
        ['name' => 'Rina Kusuma', 'email' => 'rina@j4u.test'],
        ['name' => 'Andi Pratama', 'email' => 'andi@j4u.test'],
    ];

    /** @var list<array{name: string, phone: string|null, public_token: string}> */
    public const DOCTORS = [
        ['name' => 'Dr. Budi Santoso, Sp.PD', 'phone' => '+62 812 1000 2000', 'public_token' => 'local-doctor-budi'],
        ['name' => 'Dr. Sari Lestari, Sp.JP', 'phone' => '+62 813 3000 4000', 'public_token' => 'local-doctor-sari'],
        ['name' => 'Dr. Hendra Wijaya, Sp.N', 'phone' => '+62 811 5000 6000', 'public_token' => 'local-doctor-hendra'],
        ['name' => 'Dr. Maya Anggraini, Sp.A', 'phone' => '+62 857 7000 8000', 'public_token' => 'local-doctor-maya'],
        // No deals yet and no phone: tests the empty portal and optional contact.
        ['name' => 'Dr. Fajar Nugroho', 'phone' => null, 'public_token' => 'local-doctor-fajar'],
    ];

    public function run(): void
    {
        foreach (self::ADMINS as $admin) {
            $user = User::firstOrNew(['email' => $admin['email']]);
            $user->fill([
                'name' => $admin['name'],
                'role' => UserRole::J4U,
                'password' => self::PASSWORD,
            ]);
            $user->email_verified_at = Carbon::now();
            $user->save();
        }

        foreach (self::DOCTORS as $doctor) {
            User::updateOrCreate(
                ['public_token' => $doctor['public_token']],
                [
                    'name' => $doctor['name'],
                    'phone' => $doctor['phone'] !== null ? ContactInfo::normalizePhone($doctor['phone']) : null,
                    'role' => UserRole::Doctor,
                    'email' => null,
                    'password' => null,
                ],
            );
        }
    }
}
