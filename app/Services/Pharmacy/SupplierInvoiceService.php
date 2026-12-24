<?php

namespace App\Services\Pharmacy;

use App\Models\CustomerInvoiceLine;
use App\Models\EntryStock;
use App\Models\SupplierInvoice;
use App\Support\Auditing\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SupplierInvoiceService
{
    public function __construct(private readonly GstCalculator $gst) {}

    public function recalculate(SupplierInvoice $invoice): void
    {
        $this->recomputeTotals($invoice);
    }

    public function recomputeTotals(SupplierInvoice $invoice): void
    {
        $invoice->loadMissing('lines');

        $subtotal = 0.0;
        $tax = 0.0;
        $discountTotal = 0.0;
        $inclusiveTotal = 0.0;

        foreach ($invoice->lines as $line) {
            // received_qty includes the free units folded in on the form; bill only
            // the paid (non-free) portion so free stock is not charged.
            $receivedQty = (float) ($line->received_qty ?: $line->ordered_qty ?: $line->qty);
            $freeQty = (float) ($line->free_qty ?? 0);
            $qty = max(0.0, $receivedQty - $freeQty);
            $line->qty = $qty;
            if ((float) $line->received_qty <= 0 && $qty > 0) {
                $line->received_qty = $qty;
            }

            $mrp = (float) $line->mrp;
            $discountPercent = (float) $line->discount_percent;

            // Unit price from MRP and Dis%: MRP × (1 − Dis%/100) — tax-inclusive rate
            if ($mrp > 0) {
                $line->u_price = round($mrp * (1 - ($discountPercent / 100)), 2);
            }

            $gross = $mrp > 0 ? $mrp * $qty : ((float) $line->u_price * $qty);
            // Tax added on top (GST plus): Subtotal = Qty × U Price, Total = Subtotal + Tax.
            $calc = $this->gst->lineTotals((float) $line->u_price, $qty, 0.0, (float) $line->tax_percent, 'plus');
            $discountAmount = $gross - $calc['base'];

            $line->tax_amt = $calc['tax'];
            $line->grand_total = $calc['total'];
            $line->save();

            $subtotal += $calc['base'];
            $tax += $calc['tax'];
            $discountTotal += $discountAmount;
            $inclusiveTotal += $calc['total'];
        }

        $invoice->subtotal = round($subtotal, 2);
        $invoice->tax = round($tax, 2);
        $invoice->discount_total = round($discountTotal, 2);
        $invoice->total = (float) round($inclusiveTotal - (float) $invoice->bill_discount, 2);
        $invoice->balance = $invoice->total;
        $invoice->invoice_amount = $invoice->total;
        $invoice->save();
    }

    public function applyGroupDiscount(SupplierInvoice $invoice, int $groupId, float $percent): void
    {
        if ($invoice->state !== 'draft') {
            throw new \InvalidArgumentException('Group discount can only be applied on draft invoices.');
        }

        foreach ($invoice->lines as $line) {
            if ((int) $line->group_id === $groupId) {
                $line->discount_percent = $percent;
                $line->save();
            }
        }

        $this->recomputeTotals($invoice->fresh('lines'));
    }

    public function post(SupplierInvoice $invoice): void
    {
        if ($invoice->state !== 'draft') {
            throw new \InvalidArgumentException('Only draft invoices can be posted.');
        }

        $this->ensureHasSupplier($invoice);
        $this->postAndCreateStock($invoice);
    }

    /**
     * @param  array{
     *     payment_mode?: string|null,
     *     payment_amount?: float|int|string|null,
     *     cash_given?: float|int|string|null,
     *     payment_date?: string|null,
     *     payment_ref?: string|null,
     *     remarks?: string|null,
     *     validated_by?: string|null
     * }  $payment
     */
    public function pay(SupplierInvoice $invoice, array $payment = []): void
    {
        if (! in_array($invoice->state, ['draft', 'posted'], true)) {
            throw new \InvalidArgumentException('Only draft or posted invoices can be paid.');
        }

        $this->ensureHasSupplier($invoice);

        if ($invoice->state === 'draft') {
            $this->postAndCreateStock($invoice);
            $invoice = $invoice->fresh();
        }

        $amount = round((float) ($payment['payment_amount'] ?? $invoice->balance ?? $invoice->total), 2);

        $invoice->payment_mode = $payment['payment_mode'] ?? 'cash';
        $invoice->payment_amount = $amount;
        $invoice->cash_given = round((float) ($payment['cash_given'] ?? 0), 2);
        $invoice->payment_date = $payment['payment_date'] ?? now()->toDateString();
        $invoice->payment_ref = $payment['payment_ref'] ?? $invoice->displayNumber();
        if (array_key_exists('remarks', $payment) && filled($payment['remarks'])) {
            $invoice->remarks = (string) $payment['remarks'];
        }
        // Stamp the logged-in payer on Validated By (same pattern as partner payments).
        $validatedBy = filled($payment['validated_by'] ?? null)
            ? (string) $payment['validated_by']
            : (auth()->user()?->name);
        if (filled($validatedBy)) {
            $invoice->validated_by = $validatedBy;
        }
        $invoice->state = 'paid';
        $invoice->balance = 0;
        $invoice->save();
    }

    public function cancel(SupplierInvoice $invoice): void
    {
        if (! in_array($invoice->state, ['draft', 'posted'], true)) {
            throw new \InvalidArgumentException('Only draft or posted invoices can be cancelled.');
        }

        DB::transaction(function () use ($invoice): void {
            $this->removeStockForInvoice($invoice->fresh('lines') ?? $invoice);

            $invoice->state = 'cancelled';
            $invoice->save();
        });
    }

    /**
     * Remove entry_stocks created from this supplier invoice's lines.
     * Blocks cancel when any of that stock was already sold or held.
     */
    public function removeStockForInvoice(SupplierInvoice $invoice): void
    {
        $invoice->loadMissing('lines');

        $uids = $invoice->lines
            ->pluck('line_uid')
            ->filter(fn ($uid) => filled($uid))
            ->unique()
            ->values();

        if ($uids->isEmpty()) {
            return;
        }

        $stocks = EntryStock::query()
            ->whereIn('line_uid', $uids)
            ->lockForUpdate()
            ->get();

        if ($stocks->isEmpty()) {
            return;
        }

        $stockIds = $stocks->pluck('id')->all();
        $usedOnCustomerInvoice = CustomerInvoiceLine::query()
            ->whereIn('entry_stock_id', $stockIds)
            ->exists();

        if ($usedOnCustomerInvoice) {
            throw new \InvalidArgumentException(
                'Cannot cancel: products from this invoice were already sold on a customer invoice.'
            );
        }

        foreach ($stocks as $stock) {
            $itemQty = (float) ($stock->item_qty ?? 0);
            $remaining = (float) ($stock->stock ?? 0);
            $hold = (float) ($stock->hold_qty ?? 0);

            if ($hold > 0 || ($itemQty > 0 && $remaining + 0.0001 < $itemQty)) {
                throw new \InvalidArgumentException(
                    'Cannot cancel: stock from this invoice was already used or is on hold.'
                );
            }
        }

        EntryStock::query()->whereIn('id', $stockIds)->delete();

        foreach ($stocks as $stock) {
            AuditLogger::stock($stock, 'stock_delete', (float) ($stock->stock ?? 0), 0.0, 'Supplier invoice cancelled: stock removed', $invoice->displayNumber());
        }
    }

    public function ensureHasSupplier(SupplierInvoice $invoice): void
    {
        if (! $invoice->pharmacy_supplier_id) {
            throw new \InvalidArgumentException('Supplier is required before saving payment or posting the bill.');
        }
    }

    /**
     * Upsert entry_stocks for each invoice line (idempotent by line_uid).
     * Called when a supplier bill is saved so Stock Entry stays in sync.
     */
    public function syncStockFromInvoice(SupplierInvoice $invoice): void
    {
        $this->ensureHasSupplier($invoice);

        $invoice = $invoice->fresh('lines') ?? $invoice;

        foreach ($invoice->lines as $line) {
            $line->loadMissing('medicine');
            $productName = trim((string) ($line->medicine?->name ?? ''));
            if (! $line->medicine_id || $productName === '') {
                continue;
            }

            if (! $line->line_uid) {
                $line->line_uid = (string) Str::uuid();
                $line->qr_payload = 'SUPPLIER:'.$line->line_uid;
                $line->save();
            }

            // received_qty already includes free units added on the form.
            $qty = (float) ($line->received_qty ?: $line->qty);
            if ($qty <= 0) {
                continue;
            }

            $stock = EntryStock::query()->firstOrNew(['line_uid' => $line->line_uid]);
            $wasNew = ! $stock->exists;
            $previousItemQty = (float) ($stock->item_qty ?? 0);
            $previousStock = (float) ($stock->stock ?? 0);

            $stock->fill([
                'medicine_id' => $line->medicine_id,
                'potency_id' => $line->potency_id,
                'packing_id' => $line->packing_id,
                'company_id' => $line->company_id,
                'group_id' => $line->group_id,
                'rack_id' => $line->rack_id,
                'item_qty' => $qty,
                'hold_qty' => $stock->hold_qty ?? 0,
                'stock_date' => $invoice->invoice_date ?: now()->toDateString(),
                'mrp' => $line->mrp,
                'unit_price' => $line->u_price,
                'batch' => $line->batch,
                'mfd_date' => $line->mfd,
                'exp_date' => $line->exp,
                'hsn_code' => $line->hsn,
                'gst_percent' => $line->tax_percent,
            ]);

            // Preserve sold/hold reductions: adjust stock by qty delta when updating.
            if ($wasNew) {
                $stock->stock = $qty;
            } else {
                $stock->stock = max(0, round($previousStock + ($qty - $previousItemQty), 2));
            }

            $stock->save();

            $before = $wasNew ? 0.0 : $previousStock;
            $after = (float) $stock->stock;
            if (abs($after - $before) > 0.0001) {
                AuditLogger::stock(
                    $stock,
                    $after >= $before ? 'stock_in' : 'stock_out',
                    $before,
                    $after,
                    $wasNew ? 'Supplier invoice: new batch added' : 'Supplier invoice: stock synced',
                    $invoice->displayNumber(),
                    ['product' => $productName]
                );
            }
        }
    }

    /**
     * @param  Collection<int, string>|array<int, string>  $lineUids
     */
    public function removeOrphanStock(iterable $lineUids): void
    {
        $uids = collect($lineUids)->filter()->unique()->values();
        if ($uids->isEmpty()) {
            return;
        }

        $orphans = EntryStock::query()
            ->whereIn('line_uid', $uids)
            ->whereColumn('stock', 'item_qty')
            ->where('hold_qty', 0)
            ->get();

        foreach ($orphans as $stock) {
            $before = (float) $stock->stock;
            $stock->delete();
            AuditLogger::stock($stock, 'stock_delete', $before, 0.0, 'Supplier invoice: orphan stock removed');
        }
    }

    public function postAndCreateStock(SupplierInvoice $invoice): void
    {
        $this->ensureHasSupplier($invoice);

        DB::transaction(function () use ($invoice) {
            $this->recomputeTotals($invoice->fresh('lines'));
            $this->syncStockFromInvoice($invoice);

            $invoice->state = 'posted';
            $invoice->save();
        });
    }
}
