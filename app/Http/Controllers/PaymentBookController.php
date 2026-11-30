<?php

namespace App\Http\Controllers;

use App\Models\PharmacyCustomer;
use App\Services\Pharmacy\PaymentBookService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentBookController extends Controller
{
    public function __construct(
        private readonly PaymentBookService $paymentBook,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->filtersFromRequest($request);
        $data = $this->paymentBook->getPaymentBook($filters);

        return view('pharmacy.payment-book', [
            'filters' => $filters,
            'data' => $data,
            'customers' => PharmacyCustomer::orderBy('name')->get(),
        ]);
    }

    public function search(Request $request): View
    {
        return $this->index($request);
    }

    private function filtersFromRequest(Request $request): array
    {
        $customerType = strtolower((string) $request->input('customer_type', 'all'));
        if (! in_array($customerType, ['all', 'normal', 'credit'], true)) {
            $customerType = 'all';
        }

        return [
            'date_from' => $request->input('date_from', now()->toDateString()),
            'date_to' => $request->input('date_to', now()->toDateString()),
            'pharmacy_customer_id' => $request->input('pharmacy_customer_id'),
            'payment_mode' => $request->input('payment_mode'),
            'customer_type' => $customerType,
            'status' => $request->input('status'),
            'search' => $request->input('search'),
        ];
    }
}
