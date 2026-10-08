<?php

namespace Database\Seeders;

use App\Models\AccountPeriod;
use App\Models\BankDetail;
use App\Models\CustomerDiscount;
use App\Models\FiscalYear;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacyResponsible;
use App\Models\PharmacyStockLocation;
use App\Models\PharmacySupplier;
use Illuminate\Database\Seeder;

class DemoMasterSeeder extends Seeder
{
    public function run(): void
    {
        $group = PharmacyGroup::query()->updateOrCreate(
            ['name' => 'Bio-Chemic Tablets'],
            ['hsn' => '30049011', 'type' => 'rate', 'tax' => 12]
        );

        PharmacyPotency::query()->updateOrCreate(['name' => '200CH']);
        PharmacyPacking::query()->updateOrCreate(['name' => '30ML']);
        PharmacyCompany::query()->updateOrCreate(['name' => 'Dr. Willmar Schwabe India']);

        PharmacyMedicine::query()->updateOrCreate(
            ['name' => 'Arnica Montana'],
            [
                'is_available' => true,
                'can_be_sold' => true,
                'can_be_purchased' => true,
                'pharmacy_group_id' => $group->id,
                'classification' => 'Homeopathic',
            ]
        );

        $rackA = PharmacyRack::query()->updateOrCreate(['name' => 'Rack A1'], ['position' => 'A1']);
        $rackB = PharmacyRack::query()->updateOrCreate(['name' => 'Rack B2'], ['position' => 'B2']);

        $location = PharmacyStockLocation::query()->updateOrCreate(['name' => 'Main Store']);
        $location->racks()->syncWithoutDetaching([$rackA->id, $rackB->id]);

        $vipDiscount = CustomerDiscount::query()->updateOrCreate(
            ['name' => 'VIP Doctor Discount'],
            ['discount_type' => 'percentage', 'value' => 15]
        );

        PharmacySupplier::query()->updateOrCreate(
            ['gst_no' => '32AAEPM1234C1Z5'],
            [
                'name' => 'Alpha Pharma Distributors',
                'place' => 'Kochi',
                'is_b2b' => true,
                'is_b2c' => false,
                'address' => 'Industrial Estate, Kochi',
                'mobile' => '9876543210',
                'email' => 'alpha@example.com',
                'credit_limit_amount' => 50000,
                'credit_limit_days' => 45,
                'discount_category_id' => $vipDiscount->id,
            ]
        );

        PharmacyCustomer::query()->updateOrCreate(
            ['name' => 'Dr. Ramesh Kumar'],
            [
                'is_credit_customer' => true,
                'credit_limit' => 10000,
                'credit_limit_amount' => 10000,
                'credit_limit_days' => 30,
                'credit_remaining_amount' => 10000,
                'credit_end_date' => now()->addDays(30)->toDateString(),
                'credit_used_amount' => 0,
                'mobile' => '9988776655',
                'email' => 'ramesh@example.com',
                'place' => 'Thrissur',
                'is_b2c' => true,
                'discount_category_id' => $vipDiscount->id,
            ]
        );

        PharmacyResponsible::query()->updateOrCreate(
            ['name' => 'Suresh Kumar'],
            [
                'mobile' => '9123456780',
                'email' => 'suresh@example.com',
                'address' => 'Pharmacy Front Desk',
            ]
        );

        BankDetail::query()->updateOrCreate(
            ['account_no' => '123456789012'],
            [
                'bank_name' => 'SBI',
                'ifsc_no' => 'SBIN0001234',
                'branch' => 'Ernakulam',
                'is_default' => true,
            ]
        );

        $fy = FiscalYear::query()->updateOrCreate(
            ['code' => 'FY26-27'],
            [
                'name' => 'FY26-27',
                'date_start' => '2026-04-01',
                'date_end' => '2027-03-31',
                'state' => 'draft',
            ]
        );

        AccountPeriod::query()->updateOrCreate(
            ['fiscal_year_id' => $fy->id, 'code' => '2026-04'],
            [
                'name' => 'April 2026',
                'date_start' => '2026-04-01',
                'date_end' => '2026-04-30',
                'state' => 'draft',
            ]
        );

    }
}
