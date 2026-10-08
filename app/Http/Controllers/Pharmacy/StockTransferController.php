<?php

namespace App\Http\Controllers\Pharmacy;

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
    public function __construct(private readonly StockService $stock) {}

    public function index(): View
    {
        return view('pharmacy.stock.transfers-index', [
            'transfers' => PharmacyStockTransfer::with(['fromRack', 'toRack'])
                ->orderByDesc('id')
                ->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        $fromRackId = $request->input('from_rack_id');
        $sourceStocks = collect();
        if ($fromRackId) {
            $sourceStocks = EntryStock::query()
                ->with('medicine')
                ->where('rack_id', $fromRackId)
                ->whereRaw('(stock - hold_qty) > 0')
                ->get();
        }

        return view('pharmacy.stock.transfer-form', [
            'transfer' => new PharmacyStockTransfer(['date' => now()->toDateString(), 'state' => 'draft']),
            'racks' => PharmacyRack::orderBy('name')->get(),
            'sourceStocks' => $sourceStocks,
            'fromRackId' => $fromRackId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['nullable', 'date'],
            'from_rack_id' => ['required', 'exists:pharmacy_racks,id'],
            'to_rack_id' => ['required', 'different:from_rack_id', 'exists:pharmacy_racks,id'],
            'note' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.entry_stock_id' => ['required', 'exists:entry_stocks,id'],
            'lines.*.transfer_qty' => ['required', 'numeric', 'min:0.01'],
            'lines.*.is_select' => ['nullable'],
        ]);

        $transfer = PharmacyStockTransfer::query()->create([
            'name' => 'TR/',
            'date' => $data['date'] ?? now()->toDateString(),
            'from_rack_id' => $data['from_rack_id'],
            'to_rack_id' => $data['to_rack_id'],
            'note' => $data['note'] ?? null,
            'state' => 'draft',
        ]);
        $transfer->name = 'TR/'.str_pad((string) $transfer->id, 4, '0', STR_PAD_LEFT);
        $transfer->save();

        foreach ($data['lines'] as $line) {
            if (! ($line['is_select'] ?? true)) {
                continue;
            }
            $stock = EntryStock::query()->findOrFail($line['entry_stock_id']);
            $transfer->lines()->create([
                'entry_stock_id' => $stock->id,
                'quantity' => $stock->availableQty(),
                'transfer_qty' => $line['transfer_qty'],
                'is_select' => true,
            ]);
        }

        return redirect()->route('stock.transfers.show', $transfer)->with('status', 'Transfer draft saved.');
    }

    public function show(PharmacyStockTransfer $transfer): View
    {
        $transfer->load(['lines.entryStock.medicine', 'fromRack', 'toRack']);

        return view('pharmacy.stock.transfer-show', compact('transfer'));
    }

    public function confirm(PharmacyStockTransfer $transfer): RedirectResponse
    {
        try {
            $this->stock->confirmTransfer($transfer);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['transfer' => $e->getMessage()]);
        }

        return redirect()->route('stock.transfers.show', $transfer)->with('status', 'Transfer confirmed.');
    }
}
