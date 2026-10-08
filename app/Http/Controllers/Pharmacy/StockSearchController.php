<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\PharmacyCompany;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyRack;
use App\Services\Pharmacy\StockService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockSearchController extends Controller
{
    public function __construct(private readonly StockService $stock) {}

    public function index(Request $request): View
    {
        $filters = [
            'medicine_id' => $request->input('medicine_id'),
            'rack_id' => $request->input('rack_id'),
            'company_id' => $request->input('company_id'),
            'batch' => $request->input('batch'),
            'search' => $request->input('search', $request->input('q')),
            'available_only' => $request->boolean('available_only'),
        ];

        return view('pharmacy.stock.search', [
            'filters' => $filters,
            'stocks' => $this->stock->search($filters),
            'items' => $this->stock->search($filters),
            'medicines' => PharmacyMedicine::orderBy('name')->get(),
            'racks' => PharmacyRack::orderBy('name')->get(),
            'companies' => PharmacyCompany::orderBy('name')->get(),
            'q' => $filters['search'] ?? '',
            'rack_id' => $filters['rack_id'] ?? null,
            'wizard' => $request->boolean('wizard'),
        ]);
    }
}
