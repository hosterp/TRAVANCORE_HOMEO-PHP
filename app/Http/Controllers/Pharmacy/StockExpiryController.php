<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\PharmacyRack;
use App\Services\Pharmacy\StockService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockExpiryController extends Controller
{
    public function __construct(private readonly StockService $stock) {}

    public function index(Request $request): View
    {
        $filters = [
            'days' => (int) $request->input('days', 40),
            'state' => $request->input('state'),
            'rack_id' => $request->input('rack_id'),
        ];

        return view('pharmacy.stock.expiry', [
            'filters' => $filters,
            'stocks' => $this->stock->expirySearch($filters),
            'racks' => PharmacyRack::orderBy('name')->get(),
        ]);
    }
}
