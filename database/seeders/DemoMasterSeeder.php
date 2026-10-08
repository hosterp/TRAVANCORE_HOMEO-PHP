<?php

namespace Database\Seeders;

use App\Models\AccountPeriod;
use App\Models\BankDetail;
use App\Models\CustomerDiscount;
use App\Models\CustomerGroupDiscount;
use App\Models\EntryStock;
use App\Models\FiscalYear;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyDoctor;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacyResponsible;
use App\Models\PharmacyStockLocation;
use App\Models\PharmacySupplier;
use App\Models\SupplierAdditionalDiscount;
use App\Models\SupplierDiscount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class DemoMasterSeeder extends Seeder
{
    public function run(): void
    {
        $group = PharmacyGroup::query()->updateOrCreate(
            ['name' => 'Bio-Chemic Tablets'],
            ['hsn' => '30049011', 'type' => 'rate', 'tax' => 12]
        );
        PharmacyGroup::query()->updateOrCreate(
            ['name' => 'Dilutions'],
            ['hsn' => '300490', 'type' => 'rate', 'tax' => 12]
        );
        PharmacyGroup::query()->updateOrCreate(
            ['name' => 'Ointments'],
            ['hsn' => '300490', 'type' => 'rate', 'tax' => 12]
        );
        PharmacyGroup::query()->updateOrCreate(
            ['name' => 'Tinctures'],
            ['hsn' => '300490', 'type' => 'rate', 'tax' => 18]
        );

        $potency200 = PharmacyPotency::query()->updateOrCreate(['name' => '200CH']);
        $potency30 = PharmacyPotency::query()->updateOrCreate(['name' => '30CH']);
        PharmacyPotency::query()->updateOrCreate(['name' => 'Q']);

        $pack30 = PharmacyPacking::query()->updateOrCreate(['name' => '30ML']);
        PharmacyPacking::query()->updateOrCreate(['name' => '100ML']);

        $company = PharmacyCompany::query()->updateOrCreate(['name' => 'Dr. Willmar Schwabe India']);
        PharmacyCompany::query()->updateOrCreate(['name' => 'Schwabe']);

        $rackA = PharmacyRack::query()->updateOrCreate(
            ['name' => 'Rack A1'],
            ['position' => 'Row 2, Shelf B']
        );
        $rackB = PharmacyRack::query()->updateOrCreate(
            ['name' => 'Rack B2'],
            ['position' => 'Row 1, Shelf A']
        );

        $location = PharmacyStockLocation::query()->updateOrCreate(['name' => 'Main Store Room']);
        $location->racks()->sync([$rackA->id, $rackB->id]);

        $medicine = PharmacyMedicine::query()->updateOrCreate(
            ['name' => 'Arnica Montana'],
            [
                'is_available' => true,
                'can_be_sold' => true,
                'can_be_purchased' => true,
                'pharmacy_group_id' => $group->id,
            ]
        );
        PharmacyMedicine::query()->updateOrCreate(
            ['name' => 'Rhus Tox'],
            [
                'is_available' => true,
                'can_be_sold' => true,
                'can_be_purchased' => true,
                'pharmacy_group_id' => $group->id,
            ]
        );

        $vip = CustomerDiscount::query()->updateOrCreate(
            ['name' => 'VIP Doctor Discount'],
            ['discount_type' => 'percentage', 'value' => 15]
        );
        $cgd = CustomerGroupDiscount::query()->firstOrCreate(['customer_discount_id' => $vip->id]);
        $cgd->lines()->updateOrCreate(
            [
                'company_id' => PharmacyCompany::where('name', 'Schwabe')->value('id'),
                'group_id' => PharmacyGroup::where('name', 'Dilutions')->value('id'),
                'potency_id' => $potency30->id,
                'packing_id' => $pack30->id,
            ],
            ['discount_percent' => 12.5]
        );

        $supplier = PharmacySupplier::query()->updateOrCreate(
            ['gst_no' => '32AAEPM1234C1Z5'],
            [
                'name' => 'Alpha Pharma Distributors',
                'place' => 'Kochi',
                'is_b2b' => true,
                'is_b2c' => false,
                'mobile' => '9876500001',
            ]
        );

        $sd = SupplierDiscount::query()->firstOrCreate(['pharmacy_supplier_id' => $supplier->id]);
        $sd->lines()->updateOrCreate(
            ['group_id' => PharmacyGroup::where('name', 'Ointments')->value('id')],
            ['discount_percent' => 8]
        );

        SupplierAdditionalDiscount::query()->updateOrCreate(
            [
                'pharmacy_supplier_id' => $supplier->id,
                'group_id' => PharmacyGroup::where('name', 'Tinctures')->value('id'),
            ],
            [
                'potency_id' => PharmacyPotency::where('name', 'Q')->value('id'),
                'packing_id' => PharmacyPacking::where('name', '100ML')->value('id'),
                'discount_percent' => 5,
                'expiry_months' => 6,
            ]
        );

        PharmacyResponsible::query()->updateOrCreate(
            ['mobile' => '9876543210'],
            [
                'name' => 'Suresh Kumar (Collection Executive)',
                'email' => 'suresh@pharmacy.com',
            ]
        );

        PharmacyDoctor::query()->updateOrCreate(['name' => 'Dr. Ramesh Kumar']);
        PharmacyDoctor::query()->updateOrCreate(['name' => 'Dr. Priya Nair']);

        BankDetail::query()->updateOrCreate(
            ['account_no' => '30918273645'],
            [
                'bank_name' => 'State Bank of India',
                'ifsc_no' => 'SBIN0001234',
                'branch' => 'Main Branch',
                'is_default' => true,
            ]
        );

        $fy = FiscalYear::query()->updateOrCreate(
            ['code' => 'FY26-27'],
            [
                'name' => 'Financial Year 2026-2027',
                'date_start' => '2026-04-01',
                'date_end' => '2027-03-31',
                'state' => 'draft',
            ]
        );
        AccountPeriod::query()->updateOrCreate(
            ['code' => '04/2026', 'fiscal_year_id' => $fy->id],
            [
                'name' => 'April 2026',
                'date_start' => '2026-04-01',
                'date_end' => '2026-04-30',
                'state' => 'draft',
            ]
        );

        PharmacyCustomer::query()->updateOrCreate(
            ['name' => 'Dr. Ramesh Kumar'],
            [
                'credit_limit_amount' => 10000,
                'credit_limit_days' => 30,
                'credit_remaining_amount' => 10000,
                'credit_used_amount' => 0,
                'credit_end_date' => Carbon::today()->addDays(30),
                'is_credit_customer' => true,
                'phone' => '9876501234',
                'address' => 'Ernakulam',
                'discount_category_id' => $vip->id,
            ]
        );
        PharmacyCustomer::query()->updateOrCreate(
            ['name' => 'Dr. Priya Nair'],
            [
                'phone' => '9876505678',
                'address' => 'Kochi',
                'discount_category_id' => $vip->id,
            ]
        );

        EntryStock::query()->updateOrCreate(
            ['batch' => 'BATCH-701', 'rack_id' => $rackA->id, 'medicine_id' => $medicine->id],
            [
                'potency_id' => $potency30->id,
                'packing_id' => $pack30->id,
                'company_id' => $company->id,
                'group_id' => $group->id,
                'item_qty' => 50,
                'stock' => 50,
                'hold_qty' => 0,
                'stock_date' => now()->toDateString(),
                'mrp' => 150,
                'unit_price' => 100,
                'mfd_date' => '01/2026',
                'exp_date' => Carbon::today()->addDays(25),
                'hsn_code' => '30049011',
                'gst_percent' => 12,
                'line_uid' => (string) Str::uuid(),
            ]
        );

        EntryStock::query()->updateOrCreate(
            ['batch' => 'BATCH-ARN-100', 'rack_id' => $rackA->id, 'medicine_id' => $medicine->id],
            [
                'potency_id' => $potency200->id,
                'packing_id' => $pack30->id,
                'company_id' => $company->id,
                'group_id' => $group->id,
                'item_qty' => 20,
                'stock' => 20,
                'hold_qty' => 0,
                'stock_date' => now()->toDateString(),
                'mrp' => 100,
                'unit_price' => 80,
                'mfd_date' => '02/2026',
                'exp_date' => Carbon::today()->addDays(90),
                'hsn_code' => '30049011',
                'gst_percent' => 5,
                'line_uid' => (string) Str::uuid(),
            ]
        );
    }
}
