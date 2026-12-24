<?php

namespace App\Services\Pharmacy;

use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacyStockTransfer;
use App\Support\Auditing\AuditLogger;
use App\Support\PharmacyOffice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OfficeStockService
{
    public function __construct(private readonly StockService $stock) {}

    /**
     * Stock rows for one office connection (available qty > 0).
     *
     * @return Collection<int, EntryStock>
     */
    public function stocksForOffice(string $officeKey, ?int $rackId = null, ?int $limit = 500): Collection
    {
        $connection = PharmacyOffice::connectionFor($officeKey);

        $query = EntryStock::on($connection)
            ->with(['medicine:id,name', 'potency:id,name', 'packing:id,name', 'company:id,name', 'rack:id,name', 'group:id,name'])
            ->whereRaw('(stock - hold_qty) > 0')
            ->orderByDesc('id');

        if ($rackId) {
            $query->where('rack_id', $rackId);
        }

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get()->each(function (EntryStock $stock) use ($officeKey): void {
            $stock->setAttribute('office_key', $officeKey);
            $stock->setAttribute('office_name', PharmacyOffice::label($officeKey));
        });
    }

    /**
     * Combined stock details for MAIN (or any multi-office viewer).
     *
     * @param  list<string>  $officeKeys
     * @return Collection<int, EntryStock>
     */
    public function stocksAcrossOffices(array $officeKeys, ?int $limitPerOffice = 500): Collection
    {
        $rows = collect();
        foreach ($officeKeys as $officeKey) {
            if (! PharmacyOffice::find($officeKey)) {
                continue;
            }
            $rows = $rows->concat($this->stocksForOffice($officeKey, null, $limitPerOffice));
        }

        return $rows->values();
    }

    /**
     * Racks on an office database.
     *
     * @return Collection<int, PharmacyRack>
     */
    public function racksForOffice(string $officeKey): Collection
    {
        return PharmacyRack::on(PharmacyOffice::connectionFor($officeKey))
            ->orderBy('name')
            ->get();
    }

    /**
     * Confirm a transfer. Same-office uses rack move; cross-office copies stock into the target DB.
     */
    public function confirmTransfer(PharmacyStockTransfer $transfer): void
    {
        $fromOffice = (string) ($transfer->from_office_key ?: PharmacyOffice::mainKey());
        $toOffice = (string) ($transfer->to_office_key ?: $fromOffice);

        if ($fromOffice === $toOffice) {
            $this->stock->confirmTransfer($transfer);

            return;
        }

        $this->confirmCrossOfficeTransfer($transfer, $fromOffice, $toOffice);
    }

    private function confirmCrossOfficeTransfer(
        PharmacyStockTransfer $transfer,
        string $fromOffice,
        string $toOffice
    ): void {
        if ($transfer->isDone()) {
            return;
        }
        if ($transfer->isCancelled()) {
            throw ValidationException::withMessages(['state' => 'Cancelled transfers cannot be validated.']);
        }
        if (! PharmacyOffice::find($toOffice)) {
            throw ValidationException::withMessages([
                'to_office_key' => 'Target office / database is not configured.',
            ]);
        }

        $fromConnection = PharmacyOffice::connectionFor($fromOffice);
        $toConnection = PharmacyOffice::connectionFor($toOffice);
        $targetRackName = trim((string) ($transfer->to_office_rack_name ?: 'TRANSFER'));

        DB::connection($fromConnection)->transaction(function () use (
            $transfer,
            $fromConnection,
            $toConnection,
            $targetRackName,
            $toOffice
        ): void {
            DB::connection($toConnection)->transaction(function () use (
                $transfer,
                $fromConnection,
                $toConnection,
                $targetRackName,
                $toOffice
            ): void {
                $targetRack = PharmacyRack::on($toConnection)->firstOrCreate(
                    ['name' => $targetRackName],
                    ['name' => $targetRackName]
                );

                foreach ($transfer->lines as $line) {
                    $qty = (float) $line->transfer_qty;
                    if ($qty <= 0) {
                        continue;
                    }

                    $source = EntryStock::on($fromConnection)->lockForUpdate()->findOrFail($line->entry_stock_id);
                    $source->load(['medicine', 'potency', 'packing', 'company', 'group']);

                    if ($source->availableQty() < $qty) {
                        throw ValidationException::withMessages([
                            'transfer_qty' => "Insufficient stock for batch {$source->batch} on source office.",
                        ]);
                    }

                    $sourceBefore = (float) $source->stock;
                    $source->stock = round($sourceBefore - $qty, 2);
                    $source->save();
                    AuditLogger::stock($source, 'stock_transfer', $sourceBefore, (float) $source->stock, 'Office stock transfer out', null, [
                        'reference' => 'Transfer #'.$transfer->id,
                        'office' => $fromOffice,
                    ]);

                    $medicineId = $this->resolveMasterId(
                        PharmacyMedicine::class,
                        $toConnection,
                        $source->medicine?->name,
                        ['can_be_sold' => true, 'can_be_purchased' => true]
                    );
                    $potencyId = $this->resolveMasterId(
                        PharmacyPotency::class,
                        $toConnection,
                        $source->potency?->name
                    );
                    $packingId = $this->resolveMasterId(
                        PharmacyPacking::class,
                        $toConnection,
                        $source->packing?->name
                    );
                    $companyId = $this->resolveMasterId(
                        PharmacyCompany::class,
                        $toConnection,
                        $source->company?->name
                    );
                    $groupId = $this->resolveMasterId(
                        PharmacyGroup::class,
                        $toConnection,
                        $source->group?->name,
                        [
                            'tax' => (float) ($source->group?->tax ?? $source->gst_percent ?? 5),
                            'type' => (string) ($source->group?->type ?? 'mrp'),
                        ]
                    );

                    if (! $medicineId) {
                        throw ValidationException::withMessages([
                            'lines' => 'Cannot transfer a line without a medicine name into the target database.',
                        ]);
                    }

                    $dest = EntryStock::on($toConnection)->firstOrNew([
                        'medicine_id' => $medicineId,
                        'potency_id' => $potencyId,
                        'packing_id' => $packingId,
                        'company_id' => $companyId,
                        'batch' => $source->batch,
                        'rack_id' => $targetRack->id,
                    ]);

                    if (! $dest->exists) {
                        $dest->group_id = $groupId;
                        $dest->mrp = $source->mrp;
                        $dest->unit_price = $source->unit_price;
                        $dest->mfd_date = $source->mfd_date;
                        $dest->exp_date = $source->exp_date;
                        $dest->hsn_code = $source->hsn_code;
                        $dest->gst_percent = $source->gst_percent;
                        $dest->line_uid = (string) Str::uuid();
                        $dest->stock = 0;
                        $dest->hold_qty = 0;
                        $dest->stock_date = now()->toDateString();
                    }

                    $destBefore = (float) $dest->stock;
                    $dest->stock = round($destBefore + $qty, 2);
                    $dest->item_qty = (float) $dest->stock;
                    $dest->save();
                    AuditLogger::stock($dest, 'stock_transfer', $destBefore, (float) $dest->stock, 'Office stock transfer in', null, [
                        'reference' => 'Transfer #'.$transfer->id,
                        'office' => $toOffice,
                    ]);
                }

                $transfer->to_office_key = $toOffice;
                $transfer->to_office_rack_name = $targetRack->name;
                $transfer->state = 'done';
                $transfer->save();
            });
        });
    }

    /**
     * @param  class-string  $modelClass
     * @param  array<string, mixed>  $createExtra
     */
    private function resolveMasterId(
        string $modelClass,
        string $connection,
        ?string $name,
        array $createExtra = []
    ): ?int {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }

        /** @var Model $modelClass */
        $row = $modelClass::on($connection)->firstOrCreate(
            ['name' => $name],
            array_merge(['name' => $name], $createExtra)
        );

        return (int) $row->id;
    }
}
