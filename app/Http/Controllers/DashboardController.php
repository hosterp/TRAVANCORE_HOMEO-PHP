<?php

namespace App\Http\Controllers;

use App\Services\Pharmacy\DashboardCardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardCardService $dashboard,
    ) {}

    public function index(): View
    {
        return view('pharmacy.dashboard', [
            'cards' => $this->dashboard->getCards(),
        ]);
    }
}
