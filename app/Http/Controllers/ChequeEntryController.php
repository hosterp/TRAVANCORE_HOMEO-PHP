<?php

namespace App\Http\Controllers;

use App\Models\BankDetail;
use App\Models\ChequeEntry;
use App\Models\PharmacyCustomer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChequeEntryController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $query = ChequeEntry::query()
            ->with(['customer', 'bankDetail', 'partnerPayment'])
            ->when($q !== '', function ($builder) use ($q): void {
                $like = '%'.$q.'%';
                $builder->where(function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('cheque_no', 'like', $like)
                        ->orWhere('branch', 'like', $like)
                        ->orWhere('ifsc', 'like', $like)
                        ->orWhere('state', 'like', $like)
                        ->orWhereHas('customer', function ($customer) use ($like): void {
                            $customer->where('name', 'like', $like)
                                ->orWhere('place', 'like', $like);
                        })
                        ->orWhereHas('bankDetail', function ($bank) use ($like): void {
                            $bank->where('bank_name', 'like', $like);
                        });
                });
            })
            ->orderByDesc('cheque_no')
            ->orderByDesc('id');

        if ($request->input('filter') === 'today_clearance') {
            $query->whereDate('deposit_date', now()->toDateString())
                ->whereIn('state', ['posted', 'paid', 'cleared']);
        }
        if ($request->filled('state')) {
            $query->where('state', $request->string('state'));
        }

        return view('pharmacy.cheque-entries.index', [
            'cheques' => $query->paginate(25)->withQueryString(),
            'filters' => $request->only(['filter', 'state']),
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.cheque-entries.create', [
            'customers' => PharmacyCustomer::orderBy('name')->get(),
            'banks' => BankDetail::orderBy('bank_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['state'] = 'draft';
        $next = (int) ChequeEntry::query()->count() + 1;
        $data['name'] = $data['name'] ?? ('CHQ/'.str_pad((string) $next, 4, '0', STR_PAD_LEFT));
        $cheque = ChequeEntry::create($data);

        return redirect()
            ->route('cheque-entries.show', $cheque)
            ->with('status', 'Cheque entry created.');
    }

    public function show(ChequeEntry $chequeEntry): View
    {
        $chequeEntry->load([
            'customer',
            'bankDetail',
            'partnerPayment.lines.invoice',
        ]);

        $orderedIds = ChequeEntry::query()
            ->orderByDesc('deposit_date')
            ->orderByDesc('id')
            ->pluck('id')
            ->all();
        $index = array_search($chequeEntry->id, $orderedIds, true);
        $prevId = ($index !== false && $index > 0) ? $orderedIds[$index - 1] : null;
        $nextId = ($index !== false && $index < count($orderedIds) - 1) ? $orderedIds[$index + 1] : null;

        return view('pharmacy.cheque-entries.show', [
            'cheque' => $chequeEntry,
            'nav' => [
                'prev' => $prevId,
                'next' => $nextId,
                'position' => $index === false ? null : $index + 1,
                'total' => count($orderedIds),
            ],
        ]);
    }

    public function edit(ChequeEntry $chequeEntry): View
    {
        abort_unless($chequeEntry->state === 'draft', 403, 'Only draft cheques can be edited.');

        $chequeEntry->load(['customer', 'bankDetail', 'partnerPayment']);

        return view('pharmacy.cheque-entries.edit', [
            'cheque' => $chequeEntry,
            'customers' => PharmacyCustomer::orderBy('name')->get(),
            'banks' => BankDetail::orderBy('bank_name')->get(),
        ]);
    }

    public function update(Request $request, ChequeEntry $chequeEntry): RedirectResponse
    {
        abort_unless($chequeEntry->state === 'draft', 403);
        $chequeEntry->update($this->validated($request));

        return redirect()
            ->route('cheque-entries.show', $chequeEntry)
            ->with('status', 'Cheque entry updated.');
    }

    public function destroy(ChequeEntry $chequeEntry): RedirectResponse
    {
        abort_unless(in_array($chequeEntry->state, ['draft', 'cancelled'], true), 403);
        $chequeEntry->delete();

        return redirect()
            ->route('cheque-entries.index')
            ->with('status', 'Cheque entry deleted.');
    }

    public function post(ChequeEntry $chequeEntry): RedirectResponse
    {
        abort_unless($chequeEntry->state === 'draft', 403);
        $chequeEntry->update(['state' => 'posted']);

        return back()->with('status', 'Cheque posted.');
    }

    public function clear(ChequeEntry $chequeEntry): RedirectResponse
    {
        abort_unless($chequeEntry->canClear(), 403, 'Cheque can only be cleared when deposit date is today or earlier and state is posted/paid.');
        $chequeEntry->update(['state' => 'cleared']);

        return back()->with('status', 'Cheque cleared.');
    }

    public function bounce(ChequeEntry $chequeEntry): RedirectResponse
    {
        abort_unless(in_array($chequeEntry->state, ['draft', 'posted', 'paid'], true), 403);
        $chequeEntry->update(['state' => 'bounced']);

        return back()->with('status', 'Cheque marked bounced.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $payload = $request->all();
        foreach (['cheque_date', 'deposit_date', 'bank_detail_id', 'partner_payment_id', 'branch', 'ifsc'] as $optional) {
            if (array_key_exists($optional, $payload) && $payload[$optional] === '') {
                $payload[$optional] = null;
            }
        }
        $request->merge($payload);

        return $request->validate([
            'cheque_no' => ['required', 'string', 'max:64'],
            'pharmacy_customer_id' => ['required', 'exists:pharmacy_customers,id'],
            'partner_payment_id' => ['nullable', 'exists:partner_payments,id'],
            'cheque_amount' => ['required', 'numeric', 'min:0.01'],
            'cheque_date' => ['nullable', 'date'],
            'deposit_date' => ['nullable', 'date'],
            'bank_detail_id' => ['nullable', 'exists:bank_details,id'],
            'branch' => ['nullable', 'string', 'max:128'],
            'ifsc' => ['nullable', 'string', 'max:32'],
        ]);
    }
}
