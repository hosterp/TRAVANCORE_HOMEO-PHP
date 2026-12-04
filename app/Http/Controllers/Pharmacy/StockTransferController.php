<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\EntryStock;
use App\Models\PharmacyStockTransfer;
use App\Services\Pharmacy\OfficeStockService;
use App\Support\PharmacyOffice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockTransferController extends Controller
{
    public function __construct(private readonly OfficeStockService $officeStock) {}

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
        $user = $request->user();
        $transferMode = $request->query('mode') === 'rack' ? 'rack' : 'office';
        $transferOffices = $transferMode === 'office'
            ? PharmacyOffice::transferOfficesFor($user)
            : PharmacyOffice::accessibleFor($user);
        $fromOfficeKey = (string) $request->input('from_office_key', PharmacyOffice::userOfficeKey($user));
        if (! $transferOffices->firstWhere('key', $fromOfficeKey)) {
            $fromOfficeKey = PharmacyOffice::userOfficeKey($user);
        }

        $fromRackId = $request->filled('from_rack_id') ? (int) $request->input('from_rack_id') : null;

        $transferTargets = $transferMode === 'office'
            ? PharmacyOffice::transferTargetsFor($user, $fromOfficeKey)
            : collect();
        $requestedToOfficeKey = (string) $request->input('to_office_key', '');
        $toOfficeKey = $transferMode === 'rack'
            ? $fromOfficeKey
            : ($transferTargets->firstWhere('key', $requestedToOfficeKey)['key']
                ?? $transferTargets->first()['key']
                ?? '');

        // Office transfers: no rack filter shows all in-stock rows for the source office.
        // Rack transfers still wait for a source rack before listing lines.
        $sourceStocks = collect();
        if ($transferMode === 'office' && $toOfficeKey !== '' && $fromOfficeKey !== $toOfficeKey) {
            $sourceStocks = $this->sourceStocksForOfficeRack($fromOfficeKey, $fromRackId);
        } elseif ($transferMode === 'rack' && $fromRackId) {
            $sourceStocks = $this->sourceStocksForOfficeRack($fromOfficeKey, $fromRackId);
        }

        return view('pharmacy.stock.transfer-form', [
            'transfer' => new PharmacyStockTransfer([
                'date' => now()->toDateString(),
                'state' => 'draft',
                'from_office_key' => $fromOfficeKey,
                'to_office_key' => $toOfficeKey,
            ]),
            'offices' => $transferOffices,
            'transferTargets' => $transferTargets,
            'racks' => $this->officeStock->racksForOffice($fromOfficeKey),
            'targetRacks' => $toOfficeKey !== ''
                ? $this->officeStock->racksForOffice($toOfficeKey)
                : collect(),
            'sourceStocks' => $sourceStocks,
            'fromRackId' => $fromRackId,
            'fromOfficeKey' => $fromOfficeKey,
            'toOfficeKey' => $toOfficeKey,
            'transferMode' => $transferMode,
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
            'from_rack_id' => $data['from_rack_id'] ?? null,
            'to_rack_id' => $data['to_rack_id'] ?? null,
            'note' => $data['note'] ?? null,
            'state' => 'draft',
            'from_office_key' => $data['from_office_key'],
            'to_office_key' => $data['to_office_key'],
            'to_office_rack_name' => $data['to_office_rack_name'] ?? null,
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

        $user = request()->user();
        $fromOfficeKey = (string) ($transfer->from_office_key ?: PharmacyOffice::userOfficeKey($user));
        $toOfficeKey = (string) ($transfer->to_office_key ?: $fromOfficeKey);
        $transferMode = $transfer->isCrossOffice() ? 'office' : 'rack';
        $transferOffices = $transferMode === 'office'
            ? PharmacyOffice::transferOfficesFor($user)
            : PharmacyOffice::accessibleFor($user);

        $transfer->load(['lines.entryStock.medicine', 'lines.entryStock.potency', 'lines.entryStock.packing', 'lines.entryStock.company', 'fromRack', 'toRack']);
        $fromRackId = $transfer->from_rack_id ? (int) $transfer->from_rack_id : null;
        $sourceStocks = $this->sourceStocksForOfficeRack($fromOfficeKey, $fromRackId);

        return view('pharmacy.stock.transfer-form', [
            'transfer' => $transfer,
            'offices' => $transferOffices,
            'transferTargets' => PharmacyOffice::transferTargetsFor($user, $fromOfficeKey),
            'racks' => $this->officeStock->racksForOffice($fromOfficeKey),
            'targetRacks' => $this->officeStock->racksForOffice($toOfficeKey),
            'sourceStocks' => $sourceStocks,
            'fromRackId' => $fromRackId,
            'fromOfficeKey' => $fromOfficeKey,
            'toOfficeKey' => $toOfficeKey,
            'transferMode' => $transferMode,
            'editing' => true,
        ]);
    }

    public function update(Request $request, PharmacyStockTransfer $transfer): RedirectResponse
    {
        if (! $transfer->isEditable()) {
            return back()->withErrors(['state' => 'Only draft or ready transfers can be edited.']);
        }

        $data = $this->validatedTransfer(
            $request,
            requireMatchingFromRack: $transfer->from_rack_id ? (int) $transfer->from_rack_id : null,
        );
        $preparedLines = $this->preparedLines($data);

        $transfer->update([
            'date' => $data['date'] ?? $transfer->date?->toDateString(),
            'from_rack_id' => $data['from_rack_id'] ?? $transfer->from_rack_id,
            'to_rack_id' => $data['to_rack_id'] ?? null,
            'note' => $data['note'] ?? null,
            'state' => in_array($transfer->state, ['ready'], true) ? 'ready' : 'draft',
            'from_office_key' => $data['from_office_key'],
            'to_office_key' => $data['to_office_key'],
            'to_office_rack_name' => $data['to_office_rack_name'] ?? null,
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
            $this->officeStock->confirmTransfer($transfer->fresh('lines'));
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()
            ->route('stock.transfers.show', $transfer)
            ->with('status', $transfer->fresh()?->isCrossOffice()
                ? 'Transfer validated. Stock moved to the target office database.'
                : 'Transfer validated. Stock moved between racks.');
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
        $user = $request->user();

        // ForceUppercaseInput may have uppercased keys before skip-list existed — normalize.
        $fromOfficeKey = strtolower(trim((string) ($request->input('from_office_key') ?: PharmacyOffice::userOfficeKey($user))));
        $toOfficeKey = strtolower(trim((string) ($request->input('to_office_key') ?: $fromOfficeKey)));
        $transferMode = strtolower(trim((string) $request->input('transfer_mode', '')));
        if ($transferMode === '') {
            $transferMode = ($toOfficeKey !== '' && $toOfficeKey !== $fromOfficeKey) ? 'office' : 'rack';
        }
        $request->merge([
            'transfer_mode' => $transferMode,
            'from_office_key' => $fromOfficeKey,
            'to_office_key' => $toOfficeKey !== '' ? $toOfficeKey : $fromOfficeKey,
        ]);

        $officeKeys = ($transferMode === 'office'
            ? PharmacyOffice::transferOfficesFor($user)
            : PharmacyOffice::accessibleFor($user))->pluck('key')->all();

        $fromOfficeKey = (string) $request->input('from_office_key');
        $allowedTargetOfficeKeys = $requireMatchingFromRack !== null
            ? $officeKeys
            : ($transferMode === 'rack'
                ? [$fromOfficeKey]
                : PharmacyOffice::transferTargetsFor($user, $fromOfficeKey)->pluck('key')->all());
        $data = $request->validate([
            'transfer_mode' => ['required', 'string', Rule::in(['rack', 'office'])],
            'date' => ['nullable', 'date'],
            'from_office_key' => ['required', 'string', Rule::in($officeKeys)],
            'to_office_key' => ['required', 'string', Rule::in($allowedTargetOfficeKeys)],
            'from_rack_id' => [
                $transferMode === 'rack' ? 'required' : 'nullable',
                'integer',
            ],
            'to_rack_id' => ['nullable', 'integer'],
            'to_office_rack_name' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
            'action' => ['nullable', 'in:draft,ready,transfer'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.entry_stock_id' => ['required', 'integer'],
            'lines.*.transfer_qty' => ['nullable', 'numeric', 'min:0'],
            'lines.*.is_select' => ['nullable'],
        ]);

        if ($requireMatchingFromRack !== null && (int) ($data['from_rack_id'] ?? 0) !== $requireMatchingFromRack) {
            throw ValidationException::withMessages([
                'from_rack_id' => 'Source rack cannot be changed while editing a transfer.',
            ]);
        }

        $sameOffice = $data['from_office_key'] === $data['to_office_key'];
        if (($data['transfer_mode'] === 'office' && $sameOffice)
            || ($data['transfer_mode'] === 'rack' && ! $sameOffice)) {
            throw ValidationException::withMessages([
                'to_office_key' => 'Choose a different office for an office transfer, or the same office for a rack transfer.',
            ]);
        }

        if ($sameOffice) {
            if (empty($data['from_rack_id'])) {
                throw ValidationException::withMessages([
                    'from_rack_id' => 'Select a source rack for a same-office transfer.',
                ]);
            }
            if (empty($data['to_rack_id'])) {
                throw ValidationException::withMessages([
                    'to_rack_id' => 'Select a destination rack in the same office.',
                ]);
            }
            if ((int) $data['to_rack_id'] === (int) $data['from_rack_id']) {
                throw ValidationException::withMessages([
                    'to_rack_id' => 'Destination rack must be different from the source rack.',
                ]);
            }
        } else {
            if (! PharmacyOffice::find($data['to_office_key'])) {
                throw ValidationException::withMessages([
                    'to_office_key' => 'Select a configured target database / office.',
                ]);
            }
            if (blank($data['to_office_rack_name'] ?? null) && empty($data['to_rack_id'])) {
                $data['to_office_rack_name'] = 'TRANSFER';
            }
            if (! empty($data['to_rack_id']) && blank($data['to_office_rack_name'] ?? null)) {
                $rack = $this->officeStock->racksForOffice($data['to_office_key'])
                    ->firstWhere('id', (int) $data['to_rack_id']);
                $data['to_office_rack_name'] = $rack?->name ?: 'TRANSFER';
            }
            // Cross-office uses target DB rack by name; local to_rack_id is unused.
            $data['to_rack_id'] = null;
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

        $fromConnection = PharmacyOffice::connectionFor($data['from_office_key']);
        $restrictToRack = ! empty($data['from_rack_id']);
        $preparedLines = [];
        foreach ($selectedLines as $index => $line) {
            $stock = EntryStock::on($fromConnection)->findOrFail($line['entry_stock_id']);
            if ($restrictToRack && (int) $stock->rack_id !== (int) $data['from_rack_id']) {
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
                $this->officeStock->confirmTransfer($transfer->fresh('lines'));
            } catch (ValidationException $e) {
                return redirect()
                    ->route('stock.transfers.show', $transfer)
                    ->withErrors($e->errors());
            }

            return redirect()
                ->route('stock.transfers.show', $transfer)
                ->with('status', $transfer->fresh()?->isCrossOffice()
                    ? 'Transfer validated. Stock moved to the target office database.'
                    : 'Transfer validated. Stock moved between racks.');
        }

        return redirect()
            ->route('stock.transfers.show', $transfer)
            ->with('status', 'Transfer draft saved. Mark Ready or Validate when ready.');
    }

    /**
     * @return Collection<int, EntryStock>
     */
    private function sourceStocksForOfficeRack(string $officeKey, ?int $fromRackId = null): Collection
    {
        return $this->officeStock->stocksForOffice($officeKey, $fromRackId);
    }
}
