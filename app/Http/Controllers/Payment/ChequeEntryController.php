<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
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
        $query = ChequeEntry::with(['customer', 'bank'])->latest('id');
        if ($request->boolean('today')) {
            $query->whereDate('deposit_date', now()->toDateString())->whereIn('state', ['posted', 'paid']);
        }

        return view('pharmacy.payments.cheques.index', [
            'items' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.payments.cheques.form', [
            'cheque' => new ChequeEntry(['cheque_date' => now()->addDays(7)->toDateString()]),
            'customers' => PharmacyCustomer::orderBy('name')->get(),
            'banks' => BankDetail::orderBy('bank_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pharmacy_customer_id' => 'required|exists:pharmacy_customers,id',
            'cheque_no' => 'required|string',
            'cheque_amount' => 'required|numeric|min:0.01',
            'cheque_date' => 'nullable|date',
            'deposit_date' => 'nullable|date',
            'bank_detail_id' => 'nullable|exists:bank_details,id',
            'branch' => 'nullable|string',
            'ifsc' => 'nullable|string',
        ]);
        ChequeEntry::query()->create($data + [
            'name' => 'CHQ/'.now()->format('YmdHis'),
            'state' => 'draft',
        ]);

        return redirect()->route('payments.cheques.index')->with('success', 'Cheque saved.');
    }

    public function post(ChequeEntry $cheque): RedirectResponse
    {
        $cheque->update(['state' => 'posted']);

        return back()->with('success', 'Cheque posted.');
    }

    public function clear(ChequeEntry $cheque): RedirectResponse
    {
        $cheque->update(['state' => 'cleared']);

        return back()->with('success', 'Cheque cleared.');
    }
}
