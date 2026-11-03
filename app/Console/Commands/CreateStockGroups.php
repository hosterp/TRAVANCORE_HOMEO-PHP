<?php

namespace App\Console\Commands;

use App\Models\PharmacyGroup;
use Illuminate\Console\Command;

/**
 * Creates the groups used in the stock Excel (GST/HSN taken from the most common values in that file).
 *   php artisan homeo:create-groups
 * Existing groups are left untouched. Edit the list below if any tax/HSN is wrong.
 */
class CreateStockGroups extends Command
{
    protected $signature = 'homeo:create-groups';

    protected $description = 'Create the pharmacy groups needed before importing stock';

    private const GROUPS = [
        // name                 hsn         tax
        ['DIL2',               '30049014', 5],
        ['MT',                 '30049014', 5],
        ['PATENT',             '30049014', 5],
        ['PATENT SINGLE',      '30049014', 5],
        ['TRITUR / 1X TAB',    '30049014', 5],
        ['LM POTENCY',         '30049014', 5],
        ['BIO COMBINATION2',   '30049014', 5],
        ['SUNDRIES',           '30049014', 5],
        ['LACTOSE',            '17021990', 5],
        ['REG COSMETIC',       '33049990', 5],
        ['COSMETIC2',          '33059040', 18],
        ['FOOD SUPPLEMENT',    '30049014', 18],
        ['PACKING MATERIALS',  '70109000', 18],
    ];

    public function handle(): int
    {
        foreach (self::GROUPS as [$name, $hsn, $tax]) {
            $group = PharmacyGroup::query()->firstOrCreate(
                ['name' => $name],
                ['hsn' => $hsn, 'type' => 'rate', 'tax' => $tax]
            );
            $this->line(($group->wasRecentlyCreated ? 'created  ' : 'exists   ').$name);
        }
        $this->info('Done.');

        return self::SUCCESS;
    }
}
