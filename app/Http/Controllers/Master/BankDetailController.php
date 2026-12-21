<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\BankDetail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BankDetailController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = BankDetail::query()
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.$q.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('bank_name', 'like', $like)
                        ->orWhere('account_no', 'like', $like)
                        ->orWhere('ifsc_no', 'like', $like)
                        ->orWhere('branch', 'like', $like);
                });
            })
            ->orderByDesc('is_default')
            ->orderBy('bank_name')
            ->paginate(20)
            ->withQueryString();

        return view('pharmacy.masters.bank-details.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.bank-details.form', ['item' => new BankDetail]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $bank_detail = BankDetail::create($data);

        return redirect()->route('masters.bank-details.edit', $bank_detail)->with('success', 'Bank detail created.');
    }

    public function edit(BankDetail $bank_detail): View
    {
        return view('pharmacy.masters.bank-details.form', ['item' => $bank_detail]);
    }

    public function update(Request $request, BankDetail $bank_detail): RedirectResponse
    {
        $bank_detail->update($this->validated($request));

        return redirect()->route('masters.bank-details.edit', $bank_detail)->with('success', 'Bank detail updated.');
    }

    public function destroy(BankDetail $bank_detail): RedirectResponse
    {
        $bank_detail->delete();

        return redirect()->route('masters.bank-details.index')->with('success', 'Bank detail deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:255'],
            'account_no' => ['required', 'string', 'max:50'],
            'ifsc_no' => ['required', 'string', 'max:20'],
            'branch' => ['nullable', 'string', 'max:255'],
            'is_default' => ['sometimes', 'boolean'],
        ]);
        $data['is_default'] = $request->boolean('is_default');

        return $data;
    }
}
