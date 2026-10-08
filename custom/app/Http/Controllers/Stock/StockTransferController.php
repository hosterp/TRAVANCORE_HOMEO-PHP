<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\EntryStock;
use App\Models\PharmacyRack;
use App\Models\PharmacyStockTransfer;
use App\Services\Pharmacy\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockTransferController extends Controller
{
    public function __construct(private readonly StockService $stockService) {}

    public function index(): View
    {
        return view('pharmacy.stock.transfers-index', [
            'items' => PharmacyStockTransfer::with(['fromRack', 'toRack'])->latest('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.stock.transfers-form', [
            'transfer' => new PharmacyStockTransfer(['date' => now()->toDateString()]),
            'racks' => PharmacyRack::orderBy('name')->get(),
            'stocks' => EntryStock::with('medicine')->where('stock', '>', 0)->limit(200)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => 'nullable|date',
            'from_rack_id' => 'required|exists:pharmacy_racks,id',
            'to_rack_id' => 'required|exists:pharmacy_racks,id|different:from_rack_id',
            'note' => 'nullable|string',
            'lines' => 'required|array|min:1',
            'lines.*.entry_stock_id' => 'required|exists:entry_stocks,id',
            'lines.*.transfer_qty' => 'required|numeric|min:0.01',
        ]);

        $transfer = PharmacyStockTransfer::query()->create([
            'name' => 'TR/'.now()->format('YmdHis'),
            'date' => $data['date'] ?? now()->toDateString(),
            'from_rack_id' => $data['from_rack_id'],
            'to_rack_id' => $data['to_rack_id'],
            'note' => $data['note'] ?? null,
            'state' => 'draft',
        ]);

        foreach ($data['lines'] as $line) {
            $stock = EntryStock::find($line['entry_stock_id']);
            $transfer->lines()->create([
                'entry_stock_id' => $line['entry_stock_id'],
                'quantity' => $stock?->stock ?? 0,
                'transfer_qty' => $line['transfer_qty'],
            ]);
        }

        if ($request->boolean('confirm')) {
            $this->stockService->confirmTransfer($transfer->fresh('lines'));
            return redirect()->route('stock.transfers.index')->with('success', 'Transfer completed.');
        }

        return redirect()->route('stock.transfers.index')->with('success', 'Transfer saved as draft.');
    }

    public function confirm(PharmacyStockTransfer $transfer): RedirectResponse
    {
        $this->stockService->confirmTransfer($transfer->fresh('lines'));

        return back()->with('success', 'Transfer confirmed.');
    }
}
