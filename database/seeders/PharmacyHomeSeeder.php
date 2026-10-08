<?php

namespace Database\Seeders;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyHomeCard;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PharmacyHomeSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@homeo.local'],
            [
                'name' => 'Pharmacy Admin',
                'password' => Hash::make('password'),
                'staff_password' => Hash::make('staff123'),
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

        CustomerInvoice::query()->firstOrCreate(
            ['invoice_number' => 'R0001'],
            [
                'pharmacy_customer_id' => $customer->id,
                'invoice_date' => now()->toDateString(),
                'balance' => 0,
                'total' => 1500,
                'payment_mode' => 'cash',
                'status' => 'posted',
                'state' => 'posted',
                'payment_state' => 'paid',
            ]
        );
    }
}
