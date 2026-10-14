<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\EntryStock;
use App\Models\PharmacyRack;
use App\Models\PharmacyStockTransfer;
use App\Services\Pharmacy\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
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
                ->with(['medicine', 'potency', 'packing', 'company', 'rack'])
                ->where('rack_id', $fromRackId)
                ->whereRaw('(stock - hold_qty) > 0')
                ->orderByDesc('id')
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
            'action' => ['nullable', 'in:draft,transfer'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.entry_stock_id' => ['required', 'exists:entry_stocks,id'],
            'lines.*.transfer_qty' => ['nullable', 'numeric', 'min:0'],
            'lines.*.is_select' => ['nullable'],
        ]);

        /** @var Collection<int, array<string, mixed>> $selectedLines */
        $selectedLines = collect($data['lines'])
            ->filter(fn (array $line): bool => (bool) ($line['is_select'] ?? false))
            ->values();

        if ($selectedLines->isEmpty()) {
            throw ValidationException::withMessages([
                'lines' => 'Select at least one stock line to transfer.',
            ]);
        }

        $preparedLines = [];
        foreach ($selectedLines as $index => $line) {
            $stock = EntryStock::query()->findOrFail($line['entry_stock_id']);
            if ((int) $stock->rack_id !== (int) $data['from_rack_id']) {
                throw ValidationException::withMessages([
                    "lines.$index.entry_stock_id" => 'Selected stock does not belong to the source rack.',
                ]);
            }

            $available = $stock->availableQty();
            $transferQty = round((float) ($line['transfer_qty'] ?? 0), 2);

            if ($transferQty <= 0) {
                throw ValidationException::withMessages([
                    "lines.$index.transfer_qty" => 'Transfer Qty must be greater than zero for selected lines.',
                ]);
            }

            if ($transferQty > $available) {
                throw ValidationException::withMessages([
                    "lines.$index.transfer_qty" => "Transfer Qty cannot exceed available stock ({$available}) for batch {$stock->batch}.",
                ]);
            }

            $preparedLines[] = [
                'entry_stock_id' => $stock->id,
                'quantity' => $available,
                'transfer_qty' => $transferQty,
            ];
        }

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

        foreach ($preparedLines as $preparedLine) {
            $transfer->lines()->create($preparedLine);
        }

        $shouldTransfer = ($data['action'] ?? 'draft') === 'transfer';

        if ($shouldTransfer) {
            try {
                $this->stock->confirmTransfer($transfer->fresh('lines'));
            } catch (ValidationException $e) {
                return redirect()
                    ->route('stock.transfers.show', $transfer)
                    ->withErrors($e->errors());
            }

            return redirect()
                ->route('stock.transfers.show', $transfer)
                ->with('status', 'Stock transferred successfully.');
        }

        return redirect()
            ->route('stock.transfers.show', $transfer)
            ->with('status', 'Transfer draft saved. Use Transfer to move full or partial quantities.');
    }

    public function show(PharmacyStockTransfer $transfer): View
    {
        $transfer->load(['lines.entryStock.medicine', 'fromRack', 'toRack']);

        return view('pharmacy.stock.transfer-show', compact('transfer'));
    }

    public function confirm(PharmacyStockTransfer $transfer): RedirectResponse
    {
        try {
            $this->stock->confirmTransfer($transfer->fresh('lines'));
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()
            ->route('stock.transfers.show', $transfer)
            ->with('status', 'Transfer confirmed.');
    }
}
