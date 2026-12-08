<?php

namespace Database\Seeders;

use App\Enums\DealStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Deal;
use App\Models\Item;
use App\Models\Package;
use App\Models\Sponsor;
use App\Models\User;
use App\Support\DealNumber;
use Illuminate\Database\Seeder;

/**
 * Local/staging demo data: two non-login doctors and one finalized example
 * deal. Never seeded in production (see DatabaseSeeder).
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedDoctors();
        $this->seedExampleDeal();
    }

    protected function seedDoctors(): void
    {
        $doctors = [
            ['name' => 'Dr. Budi Santoso', 'phone' => '+62 812 1000 2000', 'public_token' => 'demo-doctor-budi'],
            ['name' => 'Dr. Sari Lestari', 'phone' => '+62 813 3000 4000', 'public_token' => 'demo-doctor-sari'],
        ];

        foreach ($doctors as $doctor) {
            User::updateOrCreate(
                ['public_token' => $doctor['public_token']],
                [
                    'name' => $doctor['name'],
                    'phone' => $doctor['phone'],
                    'role' => UserRole::Doctor,
                    'email' => null,
                    'password' => null,
                ]
            );
        }
    }

    /**
     * One finalized deal with payment terms and generated material checklist.
     */
    protected function seedExampleDeal(): void
    {
        if (Deal::where('sponsor_id', Sponsor::where('company_name', 'PT Pharma Sejahtera')->value('id'))->exists()) {
            return;
        }

        $doctor = User::doctors()->orderBy('id')->firstOrFail();
        $diamond = Package::where('name', 'Diamond')->firstOrFail();

        $sponsor = Sponsor::firstOrCreate(
            ['company_name' => 'PT Pharma Sejahtera'],
            ['pic_name' => 'Rina Wijaya', 'pic_contact' => '+62 812 9000 1000'],
        );

        $deal = Deal::create([
            'deal_number' => DealNumber::next(),
            'doctor_id' => $doctor->id,
            'sponsor_id' => $sponsor->id,
            'package_id' => $diamond->id,
            'final_price' => 3_529_500_000,
            'status' => DealStatus::Draft,
        ]);

        $deal->items()->attach(
            $diamond->items->mapWithKeys(fn ($item): array => [
                $item->id => [
                    'is_addon' => false,
                    'custom_price' => null,
                    'quantity' => $item->getAttribute('pivot')->quantity,
                ],
            ])->all()
        );

        $addon = Item::where('name', 'Gala Dinner Naming Rights')->firstOrFail();
        $deal->items()->attach($addon->id, ['is_addon' => true, 'custom_price' => $addon->default_price, 'quantity' => 1]);

        $deal->paymentTerms()->createMany([
            ['description' => 'Termin 1 (DP 50%)', 'due_date' => now()->addMonths(2)->toDateString(), 'amount' => 1_764_750_000, 'status' => PaymentStatus::Paid],
            ['description' => 'Termin 2 (50%)', 'due_date' => now()->addMonths(8)->toDateString(), 'amount' => 1_764_750_000, 'status' => PaymentStatus::Pending],
        ]);

        // Fires DealFinalized -> material checklist generation (observers active in seeder).
        $deal->update(['status' => DealStatus::Finalized]);
    }
}
