<?php

namespace App\Support;

use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyDoctor;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacyResponsible;
use App\Models\PharmacySupplier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Cached id/name master lists for invoice forms and report filters.
 */
class PharmacyMasterOptions
{
    private const TTL_SECONDS = 300;

    /**
     * @return Collection<int, PharmacyMedicine>
     */
    public static function sellableMedicines(): Collection
    {
        return Cache::remember('pharmacy.masters.medicines.sellable', self::TTL_SECONDS, function () {
            return PharmacyMedicine::query()
                ->where(function ($query): void {
                    $query->where('is_available', true)->orWhereNull('is_available');
                })
                ->where(function ($query): void {
                    $query->where('can_be_sold', true)->orWhereNull('can_be_sold');
                })
                ->orderBy('name')
                ->get(['id', 'name', 'can_be_sold', 'is_available', 'pharmacy_group_id']);
        });
    }

    /**
     * @return Collection<int, PharmacyMedicine>
     */
    public static function purchasableMedicines(): Collection
    {
        return Cache::remember('pharmacy.masters.medicines.purchasable', self::TTL_SECONDS, function () {
            return PharmacyMedicine::query()
                ->where(function ($query): void {
                    $query->where('is_available', true)->orWhereNull('is_available');
                })
                ->where(function ($query): void {
                    $query->where('can_be_purchased', true)->orWhereNull('can_be_purchased');
                })
                ->orderBy('name')
                ->get(['id', 'name', 'can_be_purchased', 'is_available', 'pharmacy_group_id']);
        });
    }

    /**
     * @return Collection<int, PharmacyCustomer>
     */
    public static function customers(): Collection
    {
        return Cache::remember('pharmacy.masters.customers.basic', self::TTL_SECONDS, function () {
            return PharmacyCustomer::query()
                ->orderBy('name')
                ->get([
                    'id',
                    'name',
                    'place',
                    'mobile',
                    'phone',
                    'address',
                    'is_credit_customer',
                    'is_b2b',
                    'is_b2c',
                    'old_balance',
                    'advance_amount',
                    'credit_limit',
                    'credit_limit_amount',
                    'credit_used_amount',
                    'credit_remaining_amount',
                    'discount_category_id',
                ]);
        });
    }

    /**
     * @return Collection<int, PharmacySupplier>
     */
    public static function suppliers(): Collection
    {
        return Cache::remember('pharmacy.masters.suppliers.basic', self::TTL_SECONDS, function () {
            return PharmacySupplier::query()
                ->orderBy('name')
                ->get(['id', 'name', 'place', 'mobile', 'address', 'state']);
        });
    }

    /**
     * @return Collection<int, PharmacyPotency>
     */
    public static function potencies(): Collection
    {
        return Cache::remember('pharmacy.masters.potencies', self::TTL_SECONDS, fn () => PharmacyPotency::query()->orderBy('name')->get(['id', 'name']));
    }

    /**
     * @return Collection<int, PharmacyPacking>
     */
    public static function packings(): Collection
    {
        return Cache::remember('pharmacy.masters.packings', self::TTL_SECONDS, fn () => PharmacyPacking::query()->orderBy('name')->get(['id', 'name']));
    }

    /**
     * @return Collection<int, PharmacyCompany>
     */
    public static function companies(): Collection
    {
        return Cache::remember('pharmacy.masters.companies', self::TTL_SECONDS, fn () => PharmacyCompany::query()->orderBy('name')->get(['id', 'name']));
    }

    /**
     * @return Collection<int, PharmacyGroup>
     */
    public static function groups(): Collection
    {
        return Cache::remember('pharmacy.masters.groups', self::TTL_SECONDS, fn () => PharmacyGroup::query()->orderBy('name')->get(['id', 'name', 'tax', 'hsn']));
    }

    /**
     * @return Collection<int, PharmacyRack>
     */
    public static function racks(): Collection
    {
        return Cache::remember('pharmacy.masters.racks', self::TTL_SECONDS, fn () => PharmacyRack::query()->orderBy('name')->get(['id', 'name']));
    }

    /**
     * @return Collection<int, PharmacyDoctor>
     */
    public static function doctors(): Collection
    {
        return Cache::remember('pharmacy.masters.doctors', self::TTL_SECONDS, fn () => PharmacyDoctor::query()->orderBy('name')->get(['id', 'name']));
    }

    /**
     * @return Collection<int, PharmacyResponsible>
     */
    public static function responsibles(): Collection
    {
        return Cache::remember('pharmacy.masters.responsibles', self::TTL_SECONDS, fn () => PharmacyResponsible::query()->orderBy('name')->get(['id', 'name']));
    }

    public static function forgetCustomers(): void
    {
        Cache::forget('pharmacy.masters.customers.basic');
    }

    public static function forgetAll(): void
    {
        self::forgetCustomers();

        foreach ([
            'pharmacy.masters.medicines.sellable',
            'pharmacy.masters.medicines.purchasable',
            'pharmacy.masters.suppliers.basic',
            'pharmacy.masters.potencies',
            'pharmacy.masters.packings',
            'pharmacy.masters.companies',
            'pharmacy.masters.groups',
            'pharmacy.masters.racks',
            'pharmacy.masters.doctors',
            'pharmacy.masters.responsibles',
        ] as $key) {
            Cache::forget($key);
        }
    }
}
