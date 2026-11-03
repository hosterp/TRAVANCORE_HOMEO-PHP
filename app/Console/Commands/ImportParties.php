<?php

namespace App\Console\Commands;

use App\Models\PharmacyCustomer;
use App\Models\PharmacySupplier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 *   php artisan homeo:import-parties storage/app/Customer.xlsx --type=customer --dry-run
 *   php artisan homeo:import-parties storage/app/Supplier.xlsx --type=supplier
 *
 * Customer columns: Name, Mobile, Email, Credit Limit Amount, Old Balance
 * Supplier columns: Name, GST No, Reg No, B2B, B2C, DL No, Mobile, Email
 * "Name, Place" is split on the LAST comma, so "JAMES, KOTTAYAM" -> name JAMES, place KOTTAYAM.
 */
class ImportParties extends Command
{
    protected $signature = 'homeo:import-parties
        {file : Path to .xlsx / .csv}
        {--type= : customer or supplier}
        {--dry-run : Validate only, save nothing}';

    protected $description = 'Import customers or suppliers from Excel';

    public function handle(): int
    {
        $type = Str::lower((string) $this->option('type'));
        if (! in_array($type, ['customer', 'supplier'], true)) {
            $this->error('Use --type=customer or --type=supplier');

            return self::FAILURE;
        }
        if (! class_exists(IOFactory::class)) {
            $this->error('Run first:  composer require phpoffice/phpspreadsheet');

            return self::FAILURE;
        }
        $path = $this->argument('file');
        if (! is_file($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $rows = IOFactory::load($path)->getSheet(0)->toArray(null, true, false, false);
        $header = array_map(fn ($h) => Str::lower(trim((string) $h)), array_shift($rows) ?? []);
        $col = fn (array $names) => collect($names)->map(fn ($n) => array_search($n, $header, true))->first(fn ($i) => $i !== false);

        $c = [
            'name' => $col(['name', 'customer name', 'supplier name']),
            'mobile' => $col(['mobile', 'phone']),
            'email' => $col(['email']),
            'limit' => $col(['credit limit amount', 'credit limit']),
            'old' => $col(['old balance']),
            'gst' => $col(['gst no', 'gst']),
            'reg' => $col(['reg no']),
            'dl' => $col(['dl no']),
            'b2b' => $col(['b2b']),
            'b2c' => $col(['b2c']),
        ];
        if ($c['name'] === null) {
            $this->error('No "Name" column found in row 1.');

            return self::FAILURE;
        }

        $dry = (bool) $this->option('dry-run');
        $stat = ['created' => 0, 'already_exists' => 0, 'blank_name' => 0, 'failed' => 0];
        $failures = [];
        $seen = [];

        $run = function () use ($rows, $c, $type, $dry, &$stat, &$failures, &$seen): void {
            foreach ($rows as $i => $row) {
                $line = $i + 2;
                $v = fn (string $k) => $c[$k] === null ? null : ($row[$c[$k]] ?? null);

                $full = $this->clean($v('name'));
                if ($full === '') {
                    $stat['blank_name']++;

                    continue;
                }
                $name = $full;
                $place = null;
                if (($pos = strrpos($full, ',')) !== false) {
                    $place = trim(substr($full, $pos + 1)) ?: null;
                    $name = trim(substr($full, 0, $pos)) ?: $full;
                }
                $mobile = trim((string) $v('mobile')) ?: null;
                $email = trim((string) $v('email')) ?: null;

                $model = $type === 'customer' ? PharmacyCustomer::class : PharmacySupplier::class;
                $fullName = $place ? "{$name}, {$place}" : $name;

                // same name + same mobile = same party (makes re-running safe)
                $key = Str::upper($fullName).'|'.$mobile;
                if (isset($seen[$key]) || $model::query()->where('name', $fullName)->where('mobile', $mobile)->exists()) {
                    $stat['already_exists']++;

                    continue;
                }
                $seen[$key] = true;

                $data = ['name' => $name, 'place' => $place, 'mobile' => $mobile, 'email' => $email];

                if ($type === 'customer') {
                    $data['name'] = $fullName; // customers keep "Name, Place" in the name column
                    $data['credit_limit_amount'] = $this->num($v('limit'));
                    $data['old_balance'] = $this->num($v('old'));
                } else {
                    $isB2b = $this->bool($v('b2b'));
                    $data += [
                        'gst_no' => Str::upper(trim((string) $v('gst'))) ?: null,
                        'reg_no' => trim((string) $v('reg')) ?: null,
                        'dl_no' => trim((string) $v('dl')) ?: null,
                        'is_b2b' => $isB2b,
                        'is_b2c' => ! $isB2b && $this->bool($v('b2c')),
                    ];
                }

                if ($dry) {
                    $stat['created']++;

                    continue;
                }
                try {
                    $model::query()->create($data);
                    $stat['created']++;
                } catch (ValidationException $e) {
                    $stat['failed']++;
                    $failures[] = "Row {$line} ({$fullName}): ".collect($e->errors())->flatten()->implode(' ');
                }
            }
        };

        $dry ? $run() : DB::transaction($run);

        $this->table(['Result', 'Count'], collect($stat)->map(fn ($n, $k) => [$k, $n])->values()->all());
        foreach (array_slice($failures, 0, 30) as $f) {
            $this->warn($f);
        }
        $this->info($dry ? 'DRY RUN - nothing saved.' : 'Import finished.');

        return self::SUCCESS;
    }

    private function clean(mixed $v): string
    {
        return Str::upper(trim(preg_replace('/\s+/', ' ', (string) $v)));
    }

    private function num(mixed $v): float
    {
        return is_numeric($v) ? (float) $v : (float) preg_replace('/[^0-9.\-]/', '', (string) $v);
    }

    private function bool(mixed $v): bool
    {
        return in_array(Str::lower(trim((string) $v)), ['1', 'true', 'yes', 'y'], true);
    }
}
