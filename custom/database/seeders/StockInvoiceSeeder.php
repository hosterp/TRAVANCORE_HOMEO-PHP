<?php

namespace Database\Seeders;

use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacySupplier;
use Illuminate\Database\Seeder;

class StockInvoiceSeeder extends Seeder
{
    public function run(): void
    {
        $group = PharmacyGroup::query()->firstOrCreate(
            ['name' => 'Demo Group 12'],
            ['hsn' => '3004', 'type' => 'rate', 'tax' => 12]
        );
        $medicine = PharmacyMedicine::query()->firstOrCreate(
            ['name' => 'Arnica Montana'],
            [
                'is_available' => true,
                'can_be_sold' => true,
                'can_be_purchased' => true,
                'pharmacy_group_id' => $group->id,
            ]
        );
        $potency = PharmacyPotency::query()->firstOrCreate(['name' => '30C']);
        $packing = PharmacyPacking::query()->firstOrCreate(['name' => '30ml']);
        $company = PharmacyCompany::query()->firstOrCreate(['name' => 'SBL']);
        $rackA = PharmacyRack::query()->firstOrCreate(['name' => 'RACK-A'], ['position' => 'A1']);
        $rackB = PharmacyRack::query()->firstOrCreate(['name' => 'RACK-B'], ['position' => 'B1']);
        PharmacySupplier::query()->firstOrCreate(
            ['name' => 'Demo Supplier'],
            ['place' => 'Kochi', 'is_b2b' => true, 'gst_no' => '32AAAAA0000A1Z5']
        );
        PharmacyCustomer::query()->firstOrCreate(
            ['name' => 'Credit Demo Customer'],
            [
                'is_credit_customer' => true,
                'credit_limit' => 1000,
                'credit_limit_amount' => 1000,
                'credit_remaining_amount' => 1000,
                'credit_used_amount' => 0,
            ]
        );

        $batches = [
            ['batch' => 'BATCH-701', 'stock' => 100, 'rack_id' => $rackA->id, 'exp' => now()->addMonths(2)->toDateString()],
            ['batch' => 'BATCH-702', 'stock' => 50, 'rack_id' => $rackA->id, 'exp' => now()->addDays(20)->toDateString()],
            ['batch' => 'BATCH-703', 'stock' => 75, 'rack_id' => $rackB->id, 'exp' => now()->addYear()->toDateString()],
        ];

        foreach ($batches as $row) {
            EntryStock::query()->updateOrCreate(
                ['batch' => $row['batch'], 'rack_id' => $row['rack_id'], 'medicine_id' => $medicine->id],
                [
                    'potency_id' => $potency->id,
                    'packing_id' => $packing->id,
                    'company_id' => $company->id,
                    'group_id' => $group->id,
                    'item_qty' => $row['stock'],
                    'stock' => $row['stock'],
                    'hold_qty' => 0,
                    'stock_date' => now()->toDateString(),
                    'mrp' => 1000,
                    'unit_price' => 800,
                    'mfd_date' => now()->subYear()->format('m/Y'),
                    'exp_date' => $row['exp'],
                    'hsn_code' => '3004',
                    'gst_percent' => 5,
                    'line_uid' => 'seed-'.$row['batch'],
                ]
            );
        }
    }
}
