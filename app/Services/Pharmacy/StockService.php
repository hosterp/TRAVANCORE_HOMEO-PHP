<?php

namespace App\Services\Pharmacy;

use App\Models\EntryStock;
use App\Models\PharmacyStockIn;
use App\Models\PharmacyStockTransfer;
use App\Support\Auditing\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function search(array $filters = [])
    {
        $query = EntryStock::query()
            ->with(['medicine', 'potency', 'packing', 'company', 'group', 'rack'])
            ->whereNotNull('medicine_id')
            ->whereHas('medicine', function ($m): void {
                $m->whereNotNull('name')->where('name', '!=', '');
            });

        if (! empty($filters['medicine_id'])) {
            $query->where('medicine_id', (int) $filters['medicine_id']);
        }
        if (! empty($filters['rack_id'])) {
            $query->where('rack_id', (int) $filters['rack_id']);
        }
        if (! empty($filters['batch'])) {
            $query->where('batch', 'like', '%'.$filters['batch'].'%');
        }
        if (! empty($filters['search'])) {
            $like = '%'.$filters['search'].'%';
            $query->where(function ($q) use ($like) {
                $q->where('batch', 'like', $like)
                    ->orWhereHas('medicine', fn ($m) => $m->where('name', 'like', $like));
            });
        }
        if (! empty($filters['available_only'])) {
            $query->whereRaw('(stock - hold_qty) > 0');
        }

        return $query->orderBy('exp_date')->orderBy('id')->get();
    }

    public function expirySearch(array $filters = [])
    {
        $from = $filters['from'] ?? now()->toDateString();
        $to = $filters['to'] ?? now()->addDays(40)->toDateString();
        $filter = (string) ($filters['filter_type'] ?? '');

        $query = EntryStock::query()->with(['medicine', 'rack'])->whereNotNull('exp_date');

        if ($filter === '40') {
            $query->whereBetween('exp_date', [now()->toDateString(), now()->addDays(40)->toDateString()]);
        } elseif ($filter === 'expired') {
            $query->whereDate('exp_date', '<', now()->toDateString());
        } elseif ($filter === '60_120') {
            $query->whereBetween('exp_date', [now()->addDays(60)->toDateString(), now()->addDays(120)->toDateString()]);
        } elseif ($filter === 'low') {
            $query = EntryStock::query()->with(['medicine', 'rack'])->where('stock', '<', 50);
        } else {
            $query->whereBetween('exp_date', [$from, $to]);
        }

        return $query->orderBy('exp_date')->get();
    }

    public function confirmTransfer(PharmacyStockTransfer $transfer): void
    {
        if ($transfer->isDone()) {
            return;
        }
        if ($transfer->isCancelled()) {
            throw ValidationException::withMessages(['state' => 'Cancelled transfers cannot be validated.']);
        }
        if (! $transfer->from_rack_id || ! $transfer->to_rack_id) {
            throw ValidationException::withMessages(['rack' => 'Source and destination racks are required.']);
        }

        DB::transaction(function () use ($transfer) {
            foreach ($transfer->lines as $line) {
                $qty = (float) $line->transfer_qty;
                if ($qty <= 0) {
                    continue;
                }
                $source = EntryStock::query()->lockForUpdate()->findOrFail($line->entry_stock_id);
                if ($source->availableQty() < $qty) {
                    throw ValidationException::withMessages([
                        'transfer_qty' => "Insufficient stock for batch {$source->batch}.",
                    ]);
                }
                $sourceBefore = (float) $source->stock;
                $source->stock = round($sourceBefore - $qty, 2);
                $source->save();
                AuditLogger::stock($source, 'stock_transfer', $sourceBefore, (float) $source->stock, 'Rack stock transfer out', null, [
                    'reference' => 'Transfer #'.$transfer->id,
                ]);

                $dest = EntryStock::query()->firstOrNew([
                    'medicine_id' => $source->medicine_id,
                    'potency_id' => $source->potency_id,
                    'packing_id' => $source->packing_id,
                    'company_id' => $source->company_id,
                    'batch' => $source->batch,
                    'rack_id' => $transfer->to_rack_id,
                ]);
                if (! $dest->exists) {
                    $dest->fill($source->only([
                        'group_id', 'mrp', 'unit_price', 'mfd_date', 'exp_date', 'hsn_code', 'gst_percent',
                    ]));
                    $dest->line_uid = (string) Str::uuid();
                    $dest->stock = 0;
                    $dest->hold_qty = 0;
                    $dest->stock_date = now()->toDateString();
                }
                $destBefore = (float) $dest->stock;
                $dest->stock = round($destBefore + $qty, 2);
                $dest->item_qty = (float) $dest->stock;
                $dest->save();
                AuditLogger::stock($dest, 'stock_transfer', $destBefore, (float) $dest->stock, 'Rack stock transfer in', null, [
                    'reference' => 'Transfer #'.$transfer->id,
                ]);
            }
            $transfer->state = 'done';
            $transfer->save();
        });
    }

    public function confirmStockIn(PharmacyStockIn $stockIn): void
    {
        if ($stockIn->isStockedIn()) {
            return;
        }

        $stockIn->loadMissing('lines.medicine');

        if ($stockIn->lines->isEmpty()) {
            throw ValidationException::withMessages([
                'lines' => 'Add at least one medicine line before Stock In.',
            ]);
        }

        DB::transaction(function () use ($stockIn): void {
            foreach ($stockIn->lines as $line) {
                $qty = (float) $line->qty;
                if ($qty <= 0 || ! $line->medicine_id) {
                    continue;
                }

                $stock = EntryStock::query()->firstOrNew([
                    'line_uid' => $line->line_uid ?: (string) Str::uuid(),
                ]);

                $stockBefore = (float) ($stock->stock ?? 0);

                if (! $stock->exists) {
                    $stock->line_uid = $line->line_uid ?: (string) Str::uuid();
                    $stock->hold_qty = 0;
                }

                $stock->fill([
                    'medicine_id' => $line->medicine_id,
                    'potency_id' => $line->potency_id,
                    'packing_id' => $line->packing_id,
                    'company_id' => $line->company_id,
                    'group_id' => $line->group_id,
                    'rack_id' => $line->rack_id,
                    'item_qty' => $qty,
                    'stock' => $qty,
                    'stock_date' => $stockIn->date?->toDateString() ?: now()->toDateString(),
                    'mrp' => $line->mrp,
                    'batch' => $line->batch,
                    'mfd_date' => $line->mfd_date,
                    'exp_date' => $line->exp_date,
                    'hsn_code' => $line->hsn_code,
                    'gst_percent' => $line->gst_percent,
                ]);
                $stock->save();
                AuditLogger::stock($stock, 'stock_in', $stockBefore, (float) $stock->stock, 'Stock In confirmed', null, [
                    'reference' => $stockIn->name,
                ]);

                if (! $line->line_uid) {
                    $line->line_uid = $stock->line_uid;
                    $line->save();
                }
            }

            $stockIn->state = 'stocked_in';
            $stockIn->save();
        });
    }
}
