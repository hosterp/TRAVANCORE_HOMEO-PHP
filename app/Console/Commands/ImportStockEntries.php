<?php

namespace App\Console\Commands;

use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Imports the "Medicine Stock Entry" export (one Excel row = one entry_stocks row).
 *
 *   php artisan homeo:import-stock storage/app/stock.xlsx --dry-run
 *   php artisan homeo:import-stock storage/app/stock.xlsx
 *   php artisan homeo:import-stock storage/app/stock.xlsx --skip-zero
 *
 * Columns used: Medicine, Potency, Packing, Company, Rack, Group, Batch, Item Qty, Stock,
 *               Mrp, GST(%), HSN(CODE), Mfd, Exp, Stock Date, Stock ID.
 * "Location" is ignored (entry_stocks has no location column).
 * Each row gets line_uid = IMP-<Stock ID>, so running the import again skips rows already imported.
 */
class ImportStockEntries extends Command
{
    protected $signature = 'homeo:import-stock
        {file : Path to the stock .xlsx}
        {--skip-zero : Do not import rows whose Stock is 0}
        {--dry-run : Validate only, save nothing}';

    protected $description = 'Import stock entries (entry_stocks) from Excel';

    private array $maps = [];          // type => [UPPER NAME => id]
    private array $newMasters = ['medicine' => 0, 'potency' => 0, 'packing' => 0, 'company' => 0, 'rack' => 0];

    public function handle(): int
    {
        if (! class_exists(IOFactory::class)) {
            $this->error('Run first:  composer require phpoffice/phpspreadsheet');

            return self::FAILURE;
        }
        $path = $this->argument('file');
        if (! is_file($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }
        ini_set('memory_limit', '1024M');
        $dry = (bool) $this->option('dry-run');

        $this->info('Reading Excel (can take a minute for 25,000+ rows)...');
        $rows = IOFactory::load($path)->getSheet(0)->toArray(null, true, false, false);
        $header = array_map(fn ($h) => Str::lower(trim((string) $h)), array_shift($rows) ?? []);

        $find = function (string $prefix, bool $exact = false) use ($header) {
            foreach ($header as $i => $h) {
                if ($exact ? $h === $prefix : str_starts_with($h, $prefix)) {
                    return $i;
                }
            }

            return null;
        };
        $c = [
            'medicine' => $find('medicine', true), 'potency' => $find('potency', true),
            'packing' => $find('packing', true), 'company' => $find('company', true),
            'rack' => $find('rack', true), 'group' => $find('group', true),
            'batch' => $find('batch', true), 'item_qty' => $find('item qty', true),
            'stock' => $find('stock', true), 'mrp' => $find('mrp', true),
            'gst' => $find('gst'), 'hsn' => $find('hsn'), 'mfd' => $find('mfd'),
            'exp' => $find('exp'), 'stock_date' => $find('stock date', true),
            'stock_id' => $find('stock id', true),
        ];
        foreach (['medicine', 'stock', 'stock_id'] as $must) {
            if ($c[$must] === null) {
                $this->error("Column for '{$must}' not found. Headings seen: ".implode(' | ', $header));

                return self::FAILURE;
            }
        }

        $models = [
            'medicine' => PharmacyMedicine::class, 'potency' => PharmacyPotency::class,
            'packing' => PharmacyPacking::class, 'company' => PharmacyCompany::class,
            'rack' => PharmacyRack::class,
        ];
        foreach ($models as $type => $model) {
            $this->maps[$type] = $model::query()->pluck('id', 'name')
                ->mapWithKeys(fn ($id, $name) => [Str::upper(trim($name)) => $id])->all();
        }
        $groups = PharmacyGroup::query()->get()->mapWithKeys(fn ($g) => [Str::upper(trim($g->name)) => $g])->all();
        $done = EntryStock::query()->where('line_uid', 'like', 'IMP-%')->pluck('line_uid')->flip()->all();

        $stat = ['imported' => 0, 'already_imported' => 0, 'no_medicine' => 0, 'zero_stock_skipped' => 0];
        $unknownGroups = [];
        $bar = $this->output->createProgressBar(count($rows));

        $run = function () use ($rows, $c, $models, $groups, $done, $dry, &$stat, &$unknownGroups, $bar): void {
            foreach ($rows as $row) {
                $bar->advance();
                $v = fn (string $k) => $c[$k] === null ? null : ($row[$c[$k]] ?? null);

                $medicineName = $this->upper($v('medicine'));
                if ($medicineName === '') {
                    $stat['no_medicine']++;

                    continue;
                }
                $uid = 'IMP-'.trim((string) $v('stock_id'));
                if (isset($done[$uid])) {
                    $stat['already_imported']++;

                    continue;
                }
                $stock = $this->num($v('stock'));
                if ($this->option('skip-zero') && $stock <= 0) {
                    $stat['zero_stock_skipped']++;

                    continue;
                }

                $groupName = $this->upper($v('group'));
                $group = $groupName !== '' ? ($groups[$groupName] ?? null) : null;
                if ($groupName !== '' && ! $group) {
                    $unknownGroups[$groupName] = ($unknownGroups[$groupName] ?? 0) + 1;
                }

                $ids = [];
                foreach (['medicine', 'potency', 'packing', 'company', 'rack'] as $t) {
                    $ids[$t] = $this->masterId($t, $models[$t], $this->upper($v($t)), $dry);
                }

                $done[$uid] = true;
                $stat['imported']++;
                if ($dry) {
                    continue;
                }

                EntryStock::query()->create([
                    'medicine_id' => $ids['medicine'], 'potency_id' => $ids['potency'],
                    'packing_id' => $ids['packing'], 'company_id' => $ids['company'],
                    'rack_id' => $ids['rack'], 'group_id' => $group?->id,
                    'batch' => trim((string) $v('batch')) ?: null,
                    'item_qty' => $this->num($v('item_qty')), 'stock' => $stock, 'hold_qty' => 0,
                    'mrp' => $this->num($v('mrp')),
                    'gst_percent' => $this->num($v('gst')),
                    'hsn_code' => trim((string) $v('hsn')) ?: null,
                    'mfd_date' => $this->mfdText($v('mfd')),
                    'exp_date' => $this->date($v('exp')),
                    'stock_date' => $this->date($v('stock_date')) ?? now()->toDateString(),
                    'line_uid' => $uid,
                ]);
            }
        };

        $dry ? $run() : DB::transaction($run);
        $bar->finish();
        $this->newLine(2);

        $this->table(['Result', 'Count'], collect($stat)->map(fn ($n, $k) => [$k, $n])->values()->all());
        $this->table(['New master created', 'Count'], collect($this->newMasters)->map(fn ($n, $k) => [$k, $n])->values()->all());
        if ($unknownGroups) {
            arsort($unknownGroups);
            $this->warn('Groups NOT found in your Group master (rows imported with no group):');
            foreach ($unknownGroups as $g => $n) {
                $this->line("  {$g}  ({$n} rows)");
            }
        }
        $this->info($dry ? 'DRY RUN - nothing saved.' : 'Import finished.');

        return self::SUCCESS;
    }

    private function masterId(string $type, string $model, string $name, bool $dry): ?int
    {
        if ($name === '') {
            return null;
        }
        if (isset($this->maps[$type][$name])) {
            return $this->maps[$type][$name];
        }
        $this->newMasters[$type]++;
        if ($dry) {
            return $this->maps[$type][$name] = 0;
        }

        return $this->maps[$type][$name] = (int) $model::query()->create(['name' => $name])->id;
    }

    private function upper(mixed $v): string
    {
        return Str::upper(trim(preg_replace('/\s+/', ' ', (string) $v)));
    }

    private function num(mixed $v): float
    {
        return is_numeric($v) ? (float) $v : (float) preg_replace('/[^0-9.\-]/', '', (string) $v);
    }

    /** Excel serial, "1/12/2029" (day/month/year), "2026-10-29 00:00:00" ... */
    private function date(mixed $v): ?string
    {
        if ($v === null || trim((string) $v) === '') {
            return null;
        }
        try {
            if (is_numeric($v) && $v > 20000) {
                return ExcelDate::excelToDateTimeObject($v)->format('Y-m-d');
            }
            $s = trim((string) $v);
            if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $s, $m)) {
                return Carbon::create((int) $m[3], (int) $m[2], (int) $m[1])->toDateString();
            }

            return Carbon::parse($s)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function mfdText(mixed $v): ?string
    {
        return $this->date($v) ?? (trim((string) $v) ?: null);
    }
}
