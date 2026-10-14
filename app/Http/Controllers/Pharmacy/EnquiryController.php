<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyEnquiry;
use App\Models\PharmacyEnquiryLine;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnquiryController extends Controller
{
    public function index(): View
    {
        return view('pharmacy.enquiries.index', [
            'enquiries' => PharmacyEnquiry::query()
                ->with('customer')
                ->orderByDesc('id')
                ->paginate(20),
        ]);
    }

    public function create(): RedirectResponse
    {
        $enquiry = PharmacyEnquiry::query()->create([
            'enquiry_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        return redirect()->route('enquiries.edit', $enquiry);
    }

    public function edit(PharmacyEnquiry $enquiry): View
    {
        return $this->form($enquiry);
    }

    public function update(Request $request, PharmacyEnquiry $enquiry): RedirectResponse
    {
        $data = $this->validated($request);
        $this->persist($enquiry, $data);

        return redirect()
            ->route('enquiries.edit', $enquiry)
            ->with('status', 'Enquiry saved.');
    }

    public function order(PharmacyEnquiry $enquiry): RedirectResponse
    {
        if ($enquiry->state !== 'draft') {
            return back()->withErrors(['state' => 'Only draft enquiries can be ordered.']);
        }

        $enquiry->state = 'order';
        $enquiry->save();

        return redirect()
            ->route('enquiries.edit', $enquiry)
            ->with('status', 'Enquiry marked as Order.');
    }

    public function purchased(PharmacyEnquiry $enquiry): RedirectResponse
    {
        if ($enquiry->state !== 'order') {
            return back()->withErrors(['state' => 'Only ordered enquiries can be marked purchased.']);
        }

        $enquiry->state = 'purchased';
        $enquiry->save();

        return redirect()
            ->route('enquiries.edit', $enquiry)
            ->with('status', 'Enquiry marked as Purchased.');
    }

    public function printExcel(PharmacyEnquiry $enquiry): StreamedResponse
    {
        $enquiry->load(['customer', 'lines.medicine', 'lines.potency', 'lines.packing', 'lines.group']);
        $filename = 'Enquiry_Order_'.$enquiry->id.'.csv';
        $orderDate = optional($enquiry->enquiry_date)->format('d-m-Y') ?: '';

        return response()->streamDownload(function () use ($enquiry, $orderDate): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['TRAVANCORE HOMEO MEDICALS']);
            fputcsv($handle, ['ORDER '.$orderDate]);
            fputcsv($handle, []);
            fputcsv($handle, ['Medicine', 'Potency', 'Packing', 'Quantity']);
            foreach ($enquiry->lines as $line) {
                fputcsv($handle, [
                    $line->medicine?->name ?: '',
                    $line->potency?->name ?: '',
                    $line->packing?->name ?: '',
                    number_format((float) $line->quantity, 2, '.', ''),
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function printPdf(PharmacyEnquiry $enquiry): View
    {
        $enquiry->load(['customer', 'lines.medicine', 'lines.potency', 'lines.packing', 'lines.group']);

        return view('pharmacy.enquiries.print', [
            'enquiry' => $enquiry,
        ]);
    }

    protected function form(PharmacyEnquiry $enquiry): View
    {
        $enquiry->loadMissing(['customer', 'lines.medicine', 'lines.group', 'lines.potency', 'lines.packing']);

        return view('pharmacy.enquiries.form', [
            'enquiry' => $enquiry,
            'customers' => PharmacyCustomer::query()->orderBy('name')->get(),
            'medicines' => PharmacyMedicine::query()->orderBy('name')->limit(500)->get(),
            'groups' => PharmacyGroup::query()->orderBy('name')->get(),
            'potencies' => PharmacyPotency::query()->orderBy('name')->get(),
            'packings' => PharmacyPacking::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * @return array{
     *     enquiry_date: string|null,
     *     pharmacy_customer_id: int|null,
     *     phone_number: string|null,
     *     address: string|null,
     *     lines: list<array<string, mixed>>
     * }
     */
    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'enquiry_date' => ['nullable', 'date'],
            'pharmacy_customer_id' => ['nullable', 'exists:pharmacy_customers,id'],
            'phone_number' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'lines' => ['nullable', 'array'],
            'lines.*.medicine_id' => ['nullable', 'exists:pharmacy_medicines,id'],
            'lines.*.group_id' => ['nullable', 'exists:pharmacy_groups,id'],
            'lines.*.potency_id' => ['nullable', 'exists:pharmacy_potencies,id'],
            'lines.*.packing_id' => ['nullable', 'exists:pharmacy_packings,id'],
            'lines.*.quantity' => ['nullable', 'numeric', 'min:0'],
        ]);

        $data['lines'] = collect($data['lines'] ?? [])
            ->filter(fn (array $line): bool => filled($line['medicine_id'] ?? null))
            ->values()
            ->all();

        return $data;
    }

    /**
     * @param  array{
     *     enquiry_date?: string|null,
     *     pharmacy_customer_id?: int|null,
     *     phone_number?: string|null,
     *     address?: string|null,
     *     lines?: list<array<string, mixed>>
     * }  $data
     */
    protected function persist(PharmacyEnquiry $enquiry, array $data): PharmacyEnquiry
    {
        return DB::transaction(function () use ($enquiry, $data) {
            $customerId = $data['pharmacy_customer_id'] ?? null;
            $phone = $data['phone_number'] ?? null;
            $address = $data['address'] ?? null;

            if ($customerId) {
                $customer = PharmacyCustomer::query()->find($customerId);
                if ($customer) {
                    if (! filled($phone)) {
                        $phone = $customer->mobile ?: $customer->phone;
                    }
                    if (! filled($address)) {
                        $address = $customer->address;
                    }
                }
            }

            $enquiry->fill([
                'enquiry_date' => $data['enquiry_date'] ?? $enquiry->enquiry_date,
                'pharmacy_customer_id' => $customerId,
                'phone_number' => $phone,
                'address' => $address,
            ])->save();

            $enquiry->lines()->delete();

            foreach (array_values($data['lines'] ?? []) as $index => $line) {
                PharmacyEnquiryLine::query()->create([
                    'pharmacy_enquiry_id' => $enquiry->id,
                    'medicine_id' => $line['medicine_id'] ?? null,
                    'group_id' => $line['group_id'] ?? null,
                    'potency_id' => $line['potency_id'] ?? null,
                    'packing_id' => $line['packing_id'] ?? null,
                    'quantity' => (float) ($line['quantity'] ?? 1),
                    'sort_order' => $index,
                ]);
            }

            return $enquiry->fresh(['lines', 'customer']) ?? $enquiry;
        });
    }
}
