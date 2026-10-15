<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\EntryStock;
use App\Models\PharmacyMedicine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ProductSearchController extends Controller
{
    /**
     * Product search wizard data for a medicine on the customer invoice.
     *
     * Matches Odoo medicine.potency.search.wizard:
     * Potency pane → Company/Pack/Stock pane → Stock batch grid.
     */
    public function show(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'medicine_id' => ['required', 'integer', 'exists:pharmacy_medicines,id'],
        ]);

        $medicine = PharmacyMedicine::query()->findOrFail($validated['medicine_id']);

        $stocks = EntryStock::query()
            ->with(['medicine', 'potency', 'packing', 'company', 'group', 'rack'])
            ->where('medicine_id', $medicine->id)
            ->whereNotNull('potency_id')
            ->whereRaw('(stock - COALESCE(hold_qty, 0)) > 0')
            ->orderBy('exp_date')
            ->orderBy('id')
            ->get();

        return response()->json([
            'medicine' => [
                'id' => $medicine->id,
                'name' => (string) $medicine->name,
            ],
            'potencies' => $this->potencyRows($stocks),
            'stocks' => $stocks->map(fn (EntryStock $stock): array => $this->stockPayload($stock))->values()->all(),
        ]);
    }

    /**
     * @param  Collection<int, EntryStock>  $stocks
     * @return list<array{id: int, label: string, available_stock: float}>
     */
    private function potencyRows(Collection $stocks): array
    {
        $qtyByPotency = [];
        $nameByPotency = [];

        foreach ($stocks as $stock) {
            $potencyId = (int) $stock->potency_id;
            if ($potencyId <= 0) {
                continue;
            }
            $qtyByPotency[$potencyId] = ($qtyByPotency[$potencyId] ?? 0.0) + $stock->availableQty();
            $nameByPotency[$potencyId] = (string) ($stock->potency?->name ?? '');
        }

        $rows = [];
        foreach ($qtyByPotency as $potencyId => $qty) {
            $rows[] = [
                'id' => $potencyId,
                'label' => $nameByPotency[$potencyId] ?: ('#'.$potencyId),
                'available_stock' => round((float) $qty, 2),
            ];
        }

        usort($rows, fn (array $a, array $b): int => strcasecmp($a['label'], $b['label']));

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function stockPayload(EntryStock $stock): array
    {
        $mrp = (float) $stock->mrp;
        $srate = (float) ($stock->unit_price ?: $mrp);

        return [
            'entry_stock_id' => $stock->id,
            'medicine_id' => $stock->medicine_id,
            'medicine_name' => $stock->medicine?->name,
            'potency_id' => $stock->potency_id,
            'potency_name' => $stock->potency?->name,
            'company_id' => $stock->company_id,
            'company_name' => $stock->company?->name,
            'packing_id' => $stock->packing_id,
            'packing_name' => $stock->packing?->name,
            'group_id' => $stock->group_id,
            'group_name' => $stock->group?->name,
            'rack_id' => $stock->rack_id,
            'rack_name' => $stock->rack?->name,
            'batch' => $stock->batch,
            'mfg' => $stock->mfd_date,
            'exp' => optional($stock->exp_date)->format('Y-m-d'),
            'expiry' => optional($stock->exp_date)->format('d/m/Y'),
            'mrp' => $mrp,
            'srate' => $srate,
            'stock' => $stock->availableQty(),
            'hsn' => $stock->hsn_code,
            'tax_percent' => (float) ($stock->gst_percent ?? 5),
        ];
    }
}
