<?php

namespace App\Services\Pharmacy;

use App\Models\EntryStock;
use App\Models\SupplierInvoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SupplierInvoiceService
{
    public function recomputeTotals(SupplierInvoice $invoice): void
    {
        $subtotal = 0.0;
        $tax = 0.0;
        foreach ($invoice->lines as $line) {
            $base = (float) $line->u_price * (float) $line->qty;
            $afterDisc = $base * (1 - ((float) $line->discount_percent / 100));
            $lineTax = $afterDisc * ((float) $line->tax_percent / 100);
            $line->tax_amt = round($lineTax, 2);
            $line->grand_total = round($afterDisc + $lineTax, 2);
            $line->save();
            $subtotal += $afterDisc;
            $tax += $lineTax;
        }
        $invoice->subtotal = round($subtotal, 2);
        $invoice->tax = round($tax, 2);
        $invoice->total = (float) round($subtotal + $tax - (float) $invoice->bill_discount, 0);
        $invoice->save();
    }

    public function applyGroupDiscount(SupplierInvoice $invoice, int $groupId, float $percent): void
    {
        foreach ($invoice->lines as $line) {
            if ((int) $line->group_id === $groupId) {
                $line->discount_percent = $percent;
                $line->save();
            }
        }
        $this->recomputeTotals($invoice->fresh('lines'));
    }

    public function postAndCreateStock(SupplierInvoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $this->recomputeTotals($invoice->fresh('lines'));
            foreach ($invoice->lines as $line) {
                if (! $line->line_uid) {
                    $line->line_uid = (string) Str::uuid();
                    $line->qr_payload = 'SUPPLIER:'.$line->line_uid;
                    $line->save();
                }
                EntryStock::query()->create([
                    'medicine_id' => $line->medicine_id,
                    'potency_id' => $line->potency_id,
                    'packing_id' => $line->packing_id,
                    'company_id' => $line->company_id,
                    'group_id' => $line->group_id,
                    'rack_id' => $line->rack_id,
                    'item_qty' => $line->qty,
                    'stock' => $line->qty,
                    'hold_qty' => 0,
                    'stock_date' => $invoice->invoice_date ?: now()->toDateString(),
                    'mrp' => $line->mrp,
                    'unit_price' => $line->u_price,
                    'batch' => $line->batch,
                    'mfd_date' => $line->mfd,
                    'exp_date' => $line->exp,
                    'hsn_code' => $line->hsn,
                    'gst_percent' => $line->tax_percent,
                    'line_uid' => $line->line_uid,
                ]);
            }
            $invoice->state = 'paid';
            $invoice->save();
        });
    }
}