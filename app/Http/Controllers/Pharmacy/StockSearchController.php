<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StockSearchController extends Controller
{
    /**
     * Stock Search opens the Stock Entry page (same live inventory list).
     */
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('stock.entries.index', $request->query());
    }
}
