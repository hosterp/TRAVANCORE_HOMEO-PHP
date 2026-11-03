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
            $sourceStocks = $this->sourceStocksForRack((int) $fromRackId);
        }

        return view('pharmacy.stock.transfer-form', [
            'transfer' => new PharmacyStockTransfer(['date' => now()->toDateString(), 'state' => 'draft']),
            'racks' => PharmacyRack::orderBy('name')->get(),
            'sourceStocks' => $sourceStocks,
            'fromRackId' => $fromRackId,
            'editing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedTransfer($request);
        $preparedLines = $this->preparedLines($data);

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

        return $this->finishAction($transfer->fresh('lines'), (string) ($data['action'] ?? 'draft'));
    }

    public function show(PharmacyStockTransfer $transfer): View
    {
        $transfer->load(['lines.entryStock.medicine', 'lines.entryStock.potency', 'lines.entryStock.packing', 'lines.entryStock.company', 'fromRack', 'toRack']);

        return view('pharmacy.stock.transfer-show', compact('transfer'));
    }

    public function edit(PharmacyStockTransfer $transfer): View|RedirectResponse
    {
        if (! $transfer->isEditable()) {
            return redirect()
                ->route('stock.transfers.show', $transfer)
                ->withErrors(['state' => 'Only draft or ready transfers can be edited.']);
        }

        $transfer->load(['lines.entryStock.medicine', 'lines.entryStock.potency', 'lines.entryStock.packing', 'lines.entryStock.company', 'fromRack', 'toRack']);
        $sourceStocks = $this->sourceStocksForRack((int) $transfer->from_rack_id);

        return view('pharmacy.stock.transfer-form', [
            'transfer' => $transfer,
            'racks' => PharmacyRack::orderBy('name')->get(),
            'sourceStocks' => $sourceStocks,
            'fromRackId' => $transfer->from_rack_id,
            'editing' => true,
        ]);
    }

    public function update(Request $request, PharmacyStockTransfer $transfer): RedirectResponse
    {
        if (! $transfer->isEditable()) {
            return back()->withErrors(['state' => 'Only draft or ready transfers can be edited.']);
        }

        $data = $this->validatedTransfer($request, requireMatchingFromRack: (int) $transfer->from_rack_id);
        $preparedLines = $this->preparedLines($data);

        $transfer->update([
            'date' => $data['date'] ?? $transfer->date?->toDateString(),
            'to_rack_id' => $data['to_rack_id'],
            'note' => $data['note'] ?? null,
            'state' => in_array($transfer->state, ['ready'], true) ? 'ready' : 'draft',
        ]);

        $transfer->lines()->delete();
        foreach ($preparedLines as $preparedLine) {
            $transfer->lines()->create($preparedLine);
        }

        return $this->finishAction($transfer->fresh('lines'), (string) ($data['action'] ?? 'draft'));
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
            ->with('status', 'Transfer validated. Stock moved between racks.');
    }

    public function markReady(PharmacyStockTransfer $transfer): RedirectResponse
    {
        if (! in_array($transfer->state, ['draft', 'ready'], true)) {
            return back()->withErrors(['state' => 'Only draft transfers can be marked ready.']);
        }

        if ($transfer->lines()->count() === 0) {
            return back()->withErrors(['lines' => 'Add at least one transfer line before marking ready.']);
        }

        $transfer->update(['state' => 'ready']);

        return redirect()
            ->route('stock.transfers.show', $transfer)
            ->with('status', 'Transfer marked ready. Validate to move stock.');
    }

    public function cancel(PharmacyStockTransfer $transfer): RedirectResponse
    {
        if (! $transfer->isEditable()) {
            return back()->withErrors(['state' => 'Done transfers cannot be cancelled.']);
        }

        $transfer->update(['state' => 'cancelled']);

        return redirect()
            ->route('stock.transfers.show', $transfer)
            ->with('status', 'Transfer cancelled.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedTransfer(Request $request, ?int $requireMatchingFromRack = null): array
    {
        $data = $request->validate([
            'date' => ['nullable', 'date'],
            'from_rack_id' => ['required', 'exists:pharmacy_racks,id'],
            'to_rack_id' => ['required', 'different:from_rack_id', 'exists:pharmacy_racks,id'],
            'note' => ['nullable', 'string'],
            'action' => ['nullable', 'in:draft,ready,transfer'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.entry_stock_id' => ['required', 'exists:entry_stocks,id'],
            'lines.*.transfer_qty' => ['nullable', 'numeric', 'min:0'],
            'lines.*.is_select' => ['nullable'],
        ]);

        if ($requireMatchingFromRack !== null && (int) $data['from_rack_id'] !== $requireMatchingFromRack) {
            throw ValidationException::withMessages([
                'from_rack_id' => 'Source rack cannot be changed while editing a transfer.',
            ]);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{entry_stock_id: int, quantity: float, transfer_qty: float}>
     */
    private function preparedLines(array $data): array
    {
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

        return $preparedLines;
    }

    private function finishAction(PharmacyStockTransfer $transfer, string $action): RedirectResponse
    {
        if ($action === 'ready') {
            $transfer->update(['state' => 'ready']);

            return redirect()
                ->route('stock.transfers.show', $transfer)
                ->with('status', 'Transfer marked ready. Validate to move stock.');
        }

        if ($action === 'transfer') {
            try {
                $this->stock->confirmTransfer($transfer->fresh('lines'));
            } catch (ValidationException $e) {
                return redirect()
                    ->route('stock.transfers.show', $transfer)
                    ->withErrors($e->errors());
            }

            return redirect()
                ->route('stock.transfers.show', $transfer)
                ->with('status', 'Transfer validated. Stock moved between racks.');
        }

        return redirect()
            ->route('stock.transfers.show', $transfer)
            ->with('status', 'Transfer draft saved. Mark Ready or Validate when ready.');
    }

    /**
     * @return Collection<int, EntryStock>
     */
    private function sourceStocksForRack(int $fromRackId): Collection
    {
        return EntryStock::query()
            ->with(['medicine', 'potency', 'packing', 'company', 'rack'])
            ->where('rack_id', $fromRackId)
            ->whereRaw('(stock - hold_qty) > 0')
            ->orderByDesc('id')
            ->get();
    }
}
