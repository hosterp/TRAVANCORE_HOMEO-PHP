<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChequeEntry;
use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Services\Pharmacy\DashboardCardService;
use App\Services\Pharmacy\PaymentBookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FlutterApiController extends Controller
{
    public function __construct(
        private readonly PaymentBookService $paymentBook,
        private readonly DashboardCardService $dashboard,
    ) {}

    public function test(): string
    {
        return 'HOMEO Laravel API is ALIVE on port '.(request()->getPort() ?: 'default').'!';
    }

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (! Auth::attempt($request->only('email', 'password'))) {
            return response()->json(['status' => 'error', 'message' => 'Invalid credentials'], 401);
        }

        $user = Auth::user();
        $token = $user->createToken('flutter')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'data' => [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'token' => $token,
            ],
        ]);
    }

    public function getPaymentBook(Request $request): JsonResponse
    {
        try {
            $filters = $request->all();
            $data = $this->paymentBook->getPaymentBook($filters);

            return response()->json(['status' => 'success', 'data' => $data]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function getPaymentHistory(Request $request): JsonResponse
    {
        try {
            $filters = array_merge($request->all(), ['section' => 'list']);
            $data = $this->paymentBook->getPaymentBook($filters);
            $data['invoice_list'] = $data['invoices'] ?? [];

            return response()->json(['status' => 'success', 'data' => $data]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function getNetAmountYesterday(Request $request): JsonResponse
    {
        try {
            $card = collect($this->dashboard->getCards())
                ->first(fn ($c) => str_contains(strtoupper($c['name']), 'NET AMOUNT'));

            return response()->json([
                'status' => 'success',
                'data' => [
                    'card_name' => 'Net Amount (Yesterday)',
                    'amount_display' => $card['count_display'] ?? '₹ 0.00',
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Stub: stock list for Flutter (Phase 0+).
     */
    public function getStock(Request $request): JsonResponse
    {
        $limit = min((int) $request->input('limit', 50), 200);
        $items = EntryStock::query()
            ->with('medicine:id,name')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (EntryStock $row) => [
                'id' => $row->id,
                'medicine_name' => $row->medicine?->name,
                'batch' => $row->batch,
                'stock' => (float) $row->stock,
                'exp_date' => $row->exp_date?->toDateString(),
                'mrp' => (float) $row->mrp,
            ]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'count' => $items->count(),
                'items' => $items,
            ],
        ]);
    }

    /**
     * Stub: unpaid dues for Flutter.
     */
    public function getUnpaidDues(Request $request): JsonResponse
    {
        $invoices = CustomerInvoice::query()
            ->with('customer:id,name')
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->where('state', 'posted')
            ->whereNotIn('payment_state', ['paid', 'in_payment', 'reversed'])
            ->orderByDesc('invoice_date')
            ->limit(min((int) $request->input('limit', 100), 200))
            ->get()
            ->map(fn (CustomerInvoice $inv) => [
                'id' => $inv->id,
                'invoice_number' => $inv->invoice_number,
                'customer_name' => $inv->customer?->name,
                'invoice_date' => $inv->invoice_date?->toDateString(),
                'balance' => (float) $inv->balance,
                'total' => (float) $inv->total,
                'payment_state' => $inv->payment_state,
            ]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'count' => $invoices->count(),
                'invoices' => $invoices,
            ],
        ]);
    }

    /**
     * Stub: cheque list for Flutter.
     */
    public function getCheques(Request $request): JsonResponse
    {
        $query = ChequeEntry::query()->with('customer:id,name')->orderByDesc('deposit_date');

        if ($request->filled('state')) {
            $query->where('state', $request->string('state'));
        }
        if ($request->boolean('today_clearance')) {
            $query->whereDate('deposit_date', now()->toDateString())
                ->whereIn('state', ['posted', 'paid']);
        }

        $cheques = $query->limit(min((int) $request->input('limit', 100), 200))->get()
            ->map(fn (ChequeEntry $c) => [
                'id' => $c->id,
                'cheque_no' => $c->cheque_no,
                'customer_name' => $c->customer?->name,
                'cheque_amount' => (float) $c->cheque_amount,
                'cheque_date' => $c->cheque_date?->toDateString(),
                'deposit_date' => $c->deposit_date?->toDateString(),
                'state' => $c->state,
            ]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'count' => $cheques->count(),
                'cheques' => $cheques,
            ],
        ]);
    }
}
