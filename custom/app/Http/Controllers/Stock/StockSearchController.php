<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\EntryStock;
use App\Models\PharmacyRack;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockSearchController extends Controller
{
    public function index(Request $request): View
    {
        $query = EntryStock::query()->with(['medicine', 'potency', 'packing', 'company', 'rack']);

        if ($search = $request->string('q')->toString()) {
            $query->whereHas('medicine', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        }
        if ($rackId = $request->integer('rack_id')) {
            $query->where('rack_id', $rackId);
        }

        return view('pharmacy.stock.search', [
            'items' => $query->orderByDesc('id')->paginate(30)->withQueryString(),
            'racks' => PharmacyRack::orderBy('name')->get(),
            'q' => $search ?? '',
            'rack_id' => $rackId ?: null,
        ]);
    }
}
