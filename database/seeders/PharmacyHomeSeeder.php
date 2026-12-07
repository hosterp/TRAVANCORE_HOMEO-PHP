<?php

namespace Database\Seeders;

use App\Models\PharmacyCustomer;
use App\Models\PharmacyHomeCard;
use App\Models\User;
use Illuminate\Database\Seeder;

class PharmacyHomeSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@homeo.local'],
            [
                'name' => 'Pharmacy Admin',
                // Plain values — User `$casts` hashed handles bcrypt (avoid double-hash).
                'password' => 'password',
                'staff_password' => 'staff123',
            ]
        );

        $cards = [
            ['name' => 'Net Amount (Yesterday)', 'sequence' => 10],
            ['name' => 'Unpaid Dues', 'sequence' => 20],
            ['name' => 'Today Cheque Clearance', 'sequence' => 30],
            ['name' => 'Credit Payment History', 'sequence' => 40],
            ['name' => 'Payment Book', 'sequence' => 50],
            ['name' => 'Payment History', 'sequence' => 60],
            ['name' => 'Employee Performance', 'sequence' => 70],
            ['name' => 'Count Of Expiring Items', 'sequence' => 80],
            ['name' => 'Nearest Expiry', 'sequence' => 90],
            ['name' => 'Item To Expire', 'sequence' => 100],
            ['name' => 'Count Of Low Stock', 'sequence' => 110],
            ['name' => 'STORE1', 'sequence' => 120],
            ['name' => 'STORE2', 'sequence' => 130],
            ['name' => 'STORE3', 'sequence' => 140],
        ];

        foreach ($cards as $card) {
            PharmacyHomeCard::query()->updateOrCreate(
                ['name' => $card['name']],
                ['sequence' => $card['sequence']]
            );
        }

        $customer = PharmacyCustomer::query()->firstOrCreate(
            ['name' => 'Demo Customer'],
            ['is_credit_customer' => false]
        );

        // Do not seed a posted invoice header without lines — the list would show
        // an amount while Open/Edit correctly shows empty product rows.
    }
}
