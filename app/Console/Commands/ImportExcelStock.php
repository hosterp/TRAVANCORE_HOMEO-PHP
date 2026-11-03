<?php

namespace App\Console\Commands;

use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacyStockLocation;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Import medicines, potencies, packings, companies, racks and opening stock
 * from ONE Excel/CSV sheet.
 *
 *   php artisan homeo:import-excel storage/app/stock.xlsx --dry-run
 *   php artisan homeo:import-excel storage/app/stock.xlsx --location="Main Store"
 *
 * Header names (row 1) are matched loosely, see ALIASES below.
 * Rows WITHOUT a qty only create the masters. Rows WITH qty > 0 also create/update stock.
 */
class ImportExcelStock extends Command
{
    protected $signature = 'homeo:import-excel
        {file : Path to .xlsx / .xls / .csv}
        {--type= : Import only one master: medicine, potency, packing, company or rack (file needs a Name column)}
        {--sheet= : Sheet name (default: first sheet)}
        {--location= : Stock location name to attach racks to (created if missing)}
        {--dry-run : Read and validate only, save nothing}';

    protected $description = 'Import medicine, potency, packing, company, rack and stock from Excel';

    private const ALIASES = [
        'medicine' => ['medicine', 'medicine name', 'product', 'product name', 'item', 'item name', 'name'],
        'potency' => ['potency', 'potency name'],
        'packing' => ['packing', 'pack', 'packing name', 'size'],
        'company' => ['company', 'company name', 'brand', 'manufacturer'],
        'rack' => ['rack', 'rack name', 'location'],
        'group' => ['group', 'group name', 'category'],
        'batch' => ['batch', 'batch no', 'batch number'],
        'qty' => ['qty', 'quantity', 'stock', 'closing stock', 'opening stock', 'stock qty'],
        'mrp' => ['mrp', 'rate', 'price'],
        'mfd' => ['mfd', 'mfg', 'mfg date', 'mfd date', 'manufacturing date'],
        'exp' => ['exp', 'expiry', 'exp date', 'expiry date'],
        'hsn' => ['hsn', 'hsn code'],
        'gst' => ['gst', 'gst %', 'gst percent', 'tax'],
        'classification' => ['classification'],
        'available' => ['available', 'is available'],
    ];

    /** @var array<string, int> cache: "type|NAME" => id */
    private array $cache = [];

    private array $stats = [
        'rows' => 0, 'skipped' => 0, 'medicines' => 0, 'potencies' => 0, 'packings' => 0,
        'companies' => 0, 'racks' => 0, 'stock_created' => 0, 'stock_updated' => 0,
    ];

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

        $book = IOFactory::load($path);
        $sheet = $this->option('sheet')
            ? $book->getSheetByName($this->option('sheet'))
            : $book->getSheet(0);
        if (! $sheet) {
            $this->error('Sheet not found. Sheets: '.implode(', ', $book->getSheetNames()));

            return self::FAILURE;
        }

        $rows = $sheet->toArray(null, true, false, false); // raw values, 0-indexed
        $header = array_shift($rows);

        if ($type = $this->option('type')) {
            return $this->importSingleMaster(Str::lower($type), $header ?? [], $rows);
        }
        $map = $this->mapHeader($header ?? []);

        if (! isset($map['medicine'])) {
            $this->error('Could not find a "Medicine" column in row 1. Found: '.implode(' | ', array_filter($header ?? [])));

            return self::FAILURE;
        }
        $this->info('Columns detected: '.collect($map)->map(fn ($i, $k) => "$k=col".($i + 1))->implode(', '));

        $dry = (bool) $this->option('dry-run');
        $location = null;
        if ($this->option('location') && ! $dry) {
            $location = PharmacyStockLocation::query()->firstOrCreate(['name' => $this->upper($this->option('location'))]);
        }

        $run = function () use ($rows, $map, $location, $dry): void {
            foreach ($rows as $i => $row) {
                $line = $i + 2; // Excel row number
                $get = fn (string $k) => isset($map[$k]) ? $row[$map[$k]] ?? null : null;

                $medicineName = $this->upper($get('medicine'));
                if ($medicineName === '') {
                    $this->stats['skipped']++;

                    continue;
                }
                $this->stats['rows']++;

                $group = $this->findGroup($get('group'));
                $medExtra = array_filter([
                    'pharmacy_group_id' => $group?->id,
                    'classification' => trim((string) $get('classification')) ?: null,
                ], fn ($v) => $v !== null);
                if (isset($map['available'])) {
                    $medExtra['is_available'] = ! in_array(Str::lower(trim((string) $get('available'))), ['false', '0', 'no', ''], true);
                }
                $medicine = $this->master('medicine', PharmacyMedicine::class, $medicineName, $dry, $medExtra);
                $potency = $this->master('potency', PharmacyPotency::class, $this->upper($get('potency')), $dry);
                $packing = $this->master('packing', PharmacyPacking::class, $this->upper($get('packing')), $dry);
                $company = $this->master('company', PharmacyCompany::class, $this->upper($get('company')), $dry);
                $rack = $this->master('rack', PharmacyRack::class, $this->upper($get('rack')), $dry);

                if ($rack && $location && ! $dry) {
                    PharmacyRack::query()->find($rack)?->stockLocations()->syncWithoutDetaching([$location->id]);
                }

                $qty = $this->num($get('qty'));
                if ($qty <= 0 || $dry) {
                    if ($qty > 0) {
                        $this->stats['stock_created']++; // counted as "would create"
                    }

                    continue;
                }

                $batch = trim((string) $get('batch')) ?: null;
                $exp = $this->date($get('exp'), true);
                $gst = $this->num($get('gst'));

                $stock = EntryStock::query()->firstOrNew([
                    'medicine_id' => $medicine,
                    'potency_id' => $potency,
                    'packing_id' => $packing,
                    'company_id' => $company,
                    'rack_id' => $rack,
                    'batch' => $batch,
                ]);
                $isNew = ! $stock->exists;
                if ($isNew) {
                    $stock->line_uid = (string) Str::uuid();
                    $stock->hold_qty = 0;
                }
                $stock->fill([
                    'group_id' => $group?->id ?? PharmacyMedicine::query()->whereKey($medicine)->value('pharmacy_group_id'),
                    'item_qty' => $qty,
                    'stock' => $qty,               // re-running the import SETS stock, it does not add twice
                    'stock_date' => now()->toDateString(),
                    'mrp' => $this->num($get('mrp')),
                    'mfd_date' => ($m = $this->date($get('mfd'), false)) ? $m : (trim((string) $get('mfd')) ?: null),
                    'exp_date' => $exp,
                    'hsn_code' => trim((string) $get('hsn')) ?: ($group?->hsn),
                    'gst_percent' => $gst > 0 ? $gst : (float) ($group?->tax ?? 0),
                ]);
                $stock->save();
                $isNew ? $this->stats['stock_created']++ : $this->stats['stock_updated']++;
            }
        };

        $dry ? $run() : DB::transaction($run);

        $this->newLine();
        $this->table(['Item', 'Count'], collect($this->stats)->map(fn ($v, $k) => [$k, $v])->values()->all());
        $this->info($dry ? 'DRY RUN - nothing saved.' : 'Import finished.');

        return self::SUCCESS;
    }

    private function importSingleMaster(string $type, array $header, array $rows): int
    {
        $models = [
            'medicine' => PharmacyMedicine::class,
            'potency' => PharmacyPotency::class,
            'packing' => PharmacyPacking::class,
            'company' => PharmacyCompany::class,
            'rack' => PharmacyRack::class,
        ];
        if (! isset($models[$type])) {
            $this->error('--type must be one of: '.implode(', ', array_keys($models)));

            return self::FAILURE;
        }

        $nameCol = null;
        foreach ($header as $idx => $title) {
            $t = Str::lower(trim((string) $title));
            if (in_array($t, ['name', $type, $type.' name'], true)) {
                $nameCol = $idx;
                break;
            }
        }
        if ($nameCol === null) {
            $this->error('No "Name" column found. Found: '.implode(' | ', array_filter($header)));

            return self::FAILURE;
        }

        $dry = (bool) $this->option('dry-run');
        $created = $existing = $blank = 0;
        $run = function () use ($rows, $nameCol, $type, $models, $dry, &$created, &$existing, &$blank): void {
            foreach ($rows as $row) {
                $name = $this->upper($row[$nameCol] ?? '');
                if ($name === '') {
                    $blank++;

                    continue;
                }
                $model = $models[$type];
                if ($model::query()->where('name', $name)->exists() || isset($this->cache[$type.'|'.$name])) {
                    $existing++;

                    continue;
                }
                $this->cache[$type.'|'.$name] = 1;
                $created++;
                if (! $dry) {
                    $model::query()->create(['name' => $name]);
                }
            }
        };
        $dry ? $run() : DB::transaction($run);

        $this->info(strtoupper($type)." -> new: {$created}, already existed/duplicate: {$existing}, blank rows: {$blank}".($dry ? '  (DRY RUN - nothing saved)' : ''));

        return self::SUCCESS;
    }

    /** @return array<string, int> */
    private function mapHeader(array $header): array
    {
        $map = [];
        foreach ($header as $idx => $title) {
            $t = Str::lower(trim((string) $title));
            foreach (self::ALIASES as $field => $names) {
                if (! isset($map[$field]) && in_array($t, $names, true)) {
                    $map[$field] = $idx;
                }
            }
        }

        return $map;
    }

    private function master(string $type, string $model, string $name, bool $dry, array $extra = []): ?int
    {
        if ($name === '') {
            return null;
        }
        $key = $type.'|'.$name;
        if (isset($this->cache[$key])) {
            return $this->cache[$key];
        }

        $found = $model::query()->where('name', $name)->first();
        if (! $found) {
            $this->stats[$type === 'medicine' ? 'medicines' : ($type === 'company' ? 'companies' : $type.'s')]++;
            if ($dry) {
                return $this->cache[$key] = 0;
            }
            $found = $model::query()->create(['name' => $name] + $extra);
        }

        return $this->cache[$key] = (int) $found->id;
    }

    private function findGroup(mixed $value): ?PharmacyGroup
    {
        $name = $this->upper($value);

        return $name === '' ? null : PharmacyGroup::query()->where('name', $name)->first();
    }

    private function upper(mixed $v): string
    {
        return Str::upper(trim(preg_replace('/\s+/', ' ', (string) $v)));
    }

    private function num(mixed $v): float
    {
        return is_numeric($v) ? (float) $v : (float) preg_replace('/[^0-9.\-]/', '', (string) $v);
    }

    /** Accepts Excel serial numbers, 2027-03-31, 31/03/2027, 03/2027, Mar-27 ... */
    private function date(mixed $v, bool $endOfMonthIfNoDay): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v) && $v > 20000) {
            return ExcelDate::excelToDateTimeObject($v)->format('Y-m-d');
        }
        $s = trim((string) $v);
        try {
            if (preg_match('/^(\d{1,2})[\/\-](\d{4})$/', $s, $m)) {      // 03/2027
                $d = Carbon::create((int) $m[2], (int) $m[1], 1);

                return ($endOfMonthIfNoDay ? $d->endOfMonth() : $d)->toDateString();
            }
            if (preg_match('/^([A-Za-z]{3,9})[\s\-\/](\d{2,4})$/', $s)) { // Mar-27
                $d = Carbon::parse('1 '.str_replace('-', ' ', $s));

                return ($endOfMonthIfNoDay ? $d->endOfMonth() : $d)->toDateString();
            }
            if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $s, $m)) { // dd/mm/yyyy
                return Carbon::create((int) $m[3], (int) $m[2], (int) $m[1])->toDateString();
            }

            return Carbon::parse($s)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
