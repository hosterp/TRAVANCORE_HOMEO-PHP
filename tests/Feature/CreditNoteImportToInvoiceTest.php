<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreditNoteImportToInvoiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_credit_note_form_wires_import_after_save_through_password_wizard(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_credit_note' => true,
        ]);

        $this->get(route('credit-notes.edit', $invoice))
            ->assertOk()
            ->assertSee('Import to Invoice')
            ->assertSee('btn-credit-import-to-invoice', false)
            ->assertSee('js-open-credit-import-wizard', false)
            ->assertSee('credit-import-password-wizard', false)
            ->assertSee('import_after_save', false)
            ->assertSee(route('credit-notes.import-to-invoice', $invoice), false);
    }

    public function test_import_after_save_persists_unsaved_products_onto_customer_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        [$customer, $medicine, $stock, $masters] = $this->makeCreditNoteCatalog('AfterSave');

        $creditNote = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_credit_note' => true,
        ]);

        // Mimic Import wizard → save form with lines (products not yet on the credit note).
        $response = $this->put(route('credit-notes.update', $creditNote), [
            'import_after_save' => '1',
            'password' => 'staff123',
            'pharmacy_customer_id' => $customer->id,
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'expense' => 0,
            'lines' => [
                [
                    'medicine_id' => $medicine->id,
                    'entry_stock_id' => $stock->id,
                    'potency_id' => $masters['potency']->id,
                    'company_id' => $masters['company']->id,
                    'packing_id' => $masters['packing']->id,
                    'group_id' => $masters['group']->id,
                    'batch' => 'CN-IMP-1',
                    'qty' => 3,
                    'mrp' => 100,
                    'discount_percent' => 0,
                    'tax_percent' => 5,
                ],
            ],
        ]);

        $invoice = CustomerInvoice::query()
            ->where('is_credit_note', false)
            ->where('pharmacy_customer_id', $customer->id)
            ->where('id', '!=', $creditNote->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($invoice);
        $response->assertRedirect(route('customer-invoices.edit', $invoice));

        $invoice->load('lines');
        $this->assertSame(1, $invoice->lines()->count());
        $this->assertSame($medicine->id, (int) $invoice->lines->first()->medicine_id);
        $this->assertSame(3.0, (float) $invoice->lines->first()->qty);

        $creditNote->refresh();
        $this->assertSame('moved_to_holding', $creditNote->state);
        $this->assertSame(1, $creditNote->lines()->count());
    }

    public function test_import_to_invoice_copies_saved_credit_note_products(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        [$customer, $medicine, $stock, $masters] = $this->makeCreditNoteCatalog('Saved');

        $creditNote = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_credit_note' => true,
        ]);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $creditNote->id,
            'medicine_id' => $medicine->id,
            'entry_stock_id' => $stock->id,
            'potency_id' => $masters['potency']->id,
            'company_id' => $masters['company']->id,
            'packing_id' => $masters['packing']->id,
            'group_id' => $masters['group']->id,
            'batch' => 'CN-SAVED-1',
            'qty' => 2,
            'mrp' => 80,
            'discount_percent' => 0,
            'tax_percent' => 5,
            'hsn' => '3004',
        ]);

        $response = $this->post(route('credit-notes.import-to-invoice', $creditNote), [
            'password' => 'staff123',
        ]);

        $invoice = CustomerInvoice::query()
            ->where('is_credit_note', false)
            ->where('pharmacy_customer_id', $customer->id)
            ->where('id', '!=', $creditNote->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($invoice);
        $response->assertRedirect(route('customer-invoices.edit', $invoice));

        $invoice->load('lines');
        $this->assertSame(1, $invoice->lines()->count());
        $this->assertSame($medicine->id, (int) $invoice->lines->first()->medicine_id);
        $this->assertSame(2.0, (float) $invoice->lines->first()->qty);
        $this->assertSame('CN-SAVED-1', $invoice->lines->first()->batch);

        $creditNote->refresh();
        $this->assertSame('moved_to_holding', $creditNote->state);
    }

    public function test_import_to_invoice_rejects_credit_note_without_products(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'CN Empty Import '.uniqid(),
        ]);
        $creditNote = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_credit_note' => true,
        ]);

        $this->from(route('credit-notes.edit', $creditNote))
            ->post(route('credit-notes.import-to-invoice', $creditNote), [
                'password' => 'staff123',
            ])
            ->assertRedirect(route('credit-notes.edit', $creditNote))
            ->assertSessionHasErrors('import');
    }

    /**
     * @return array{0: PharmacyCustomer, 1: PharmacyMedicine, 2: EntryStock, 3: array{group: PharmacyGroup, potency: PharmacyPotency, packing: PharmacyPacking, company: PharmacyCompany}}
     */
    private function makeCreditNoteCatalog(string $prefix): array
    {
        $customer = PharmacyCustomer::query()->create([
            'name' => "CN {$prefix} Cust ".uniqid(),
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => "CN {$prefix} Group ".uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => "CN {$prefix} Pot ".uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => "CN {$prefix} Pack ".uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => "CN {$prefix} Co ".uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => "CN {$prefix} Med ".uniqid(),
            'can_be_sold' => true,
            'can_be_purchased' => true,
            'pharmacy_group_id' => $group->id,
        ]);
        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'stock' => 20,
            'item_qty' => 20,
            'hold_qty' => 0,
            'mrp' => 100,
            'batch' => 'CN-'.$prefix.'-1',
        ]);

        return [$customer, $medicine, $stock, [
            'group' => $group,
            'potency' => $potency,
            'packing' => $packing,
            'company' => $company,
        ]];
    }
}
