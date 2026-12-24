<?php

namespace App\Console\Commands;

use App\Models\CustomerInvoice;
use App\Models\SupplierInvoice;
use App\Services\Pharmacy\CustomerInvoiceService;
use App\Services\Pharmacy\SupplierInvoiceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeAbandonedDrafts extends Command
{
    protected $signature = 'drafts:purge-abandoned';

    protected $description = 'Delete untouched draft invoices older than 24 hours';

    public function handle(
        CustomerInvoiceService $customerInvoices,
        SupplierInvoiceService $supplierInvoices,
    ): int {
        $cutoff = now()->subDay();
        $deleted = 0;
        $skipped = 0;

        CustomerInvoice::query()
            ->whereNull('saved_at')
            ->where('state', 'draft')
            ->where('status', 'draft')
            ->where('created_at', '<', $cutoff)
            ->orderBy('id')
            ->chunkById(100, function ($invoices) use ($customerInvoices, &$deleted, &$skipped): void {
                foreach ($invoices as $invoice) {
                    try {
                        DB::transaction(function () use ($invoice, $customerInvoices): void {
                            $customerInvoices->releaseStockAllocations(
                                $customerInvoices->stockAllocationSnapshot($invoice->loadMissing('lines')),
                                $invoice->displayNumber()
                            );
                            $invoice->lines()->delete();
                            $invoice->delete();
                        });
                        $deleted++;
                    } catch (\Throwable $e) {
                        $skipped++;
                        report($e);
                    }
                }
            });

        SupplierInvoice::query()
            ->whereNull('saved_at')
            ->where('state', 'draft')
            ->where('created_at', '<', $cutoff)
            ->orderBy('id')
            ->chunkById(100, function ($invoices) use ($supplierInvoices, &$deleted, &$skipped): void {
                foreach ($invoices as $invoice) {
                    try {
                        DB::transaction(function () use ($invoice, $supplierInvoices): void {
                            $supplierInvoices->removeStockForInvoice($invoice->fresh('lines') ?? $invoice);
                            $invoice->lines()->delete();
                            $invoice->delete();
                        });
                        $deleted++;
                    } catch (\Throwable $e) {
                        $skipped++;
                        report($e);
                    }
                }
            });

        $this->info("Deleted {$deleted} abandoned draft(s); skipped {$skipped}.");

        return self::SUCCESS;
    }
}
