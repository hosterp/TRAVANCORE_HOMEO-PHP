<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\EntryStock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class StockExpiryController extends Controller
{
    public function index(Request $request): View
    {
        $from = $request->date('from') ?: Carbon::today();
        $to = $request->date('to') ?: Carbon::today()->addDays(40);
        $filter = $request->string('filter_type')->toString();

        $query = EntryStock::query()->with(['medicine', 'rack'])->whereNotNull('exp_date');

        if ($filter === '40') {
            $query->whereBetween('exp_date', [Carbon::today(), Carbon::today()->addDays(40)]);
        } elseif ($filter === 'expired') {
            $query->where('exp_date', '<', Carbon::today());
        } elseif ($filter === '60_120') {
            $query->whereBetween('exp_date', [Carbon::today()->addDays(60), Carbon::today()->addDays(120)]);
        } elseif ($filter === 'low') {
            $query = EntryStock::query()->with(['medicine', 'rack'])->where('stock', '<', 50);
        } else {
            $query->whereBetween('exp_date', [$from, $to]);
        }

        return view('pharmacy.stock.expiry', [
            'items' => $query->orderBy('exp_date')->paginate(50)->withQueryString(),
            'from' => Carbon::parse($from)->toDateString(),
            'to' => Carbon::parse($to)->toDateString(),
            'filter_type' => $filter,
        ]);
    }
}
