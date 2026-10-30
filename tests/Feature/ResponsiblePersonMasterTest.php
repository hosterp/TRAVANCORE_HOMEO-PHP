<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyResponsible;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ResponsiblePersonMasterTest extends TestCase
{
    use DatabaseTransactions;

    public function test_master_menu_lists_and_creates_responsible_person(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $list = $this->get(route('masters.responsibles.index'));
        $list->assertOk();
        $list->assertSee('Responsible Person');
        $list->assertSee(route('masters.responsibles.create'), false);

        $create = $this->get(route('masters.responsibles.create'));
        $create->assertOk();
        $create->assertSee('Name');

        $name = 'RESP '.strtoupper(uniqid());
        $store = $this->from(route('masters.responsibles.create'))
            ->post(route('masters.responsibles.store'), [
                'name' => $name,
                'mobile' => '9876543210',
                'email' => 'resp'.uniqid().'@example.com',
                'address' => 'Clinic desk',
            ]);

        $person = PharmacyResponsible::query()->where('name', $name)->first();
        $this->assertNotNull($person);
        $store->assertRedirect(route('masters.responsibles.edit', $person));
    }

    public function test_invoice_forms_hide_responsible_person_add_icon(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $person = PharmacyResponsible::query()->create([
            'name' => 'RESP FORM '.uniqid(),
            'mobile' => '9999999999',
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'responsible_person_id' => $person->id,
            'billed_by' => $user->id,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
            'is_b2b_invoice' => false,
        ]);

        foreach ([
            'customer-invoices.edit',
            'b2b-invoices.edit',
            'holding-invoices.edit',
            'packing-slips.edit',
            'quotations.edit',
        ] as $routeName) {
            if ($routeName === 'holding-invoices.edit') {
                $invoice->update([
                    'is_holding_invoice' => true,
                    'holding_is_open' => true,
                ]);
            } elseif ($routeName === 'packing-slips.edit') {
                $invoice->update([
                    'is_holding_invoice' => false,
                    'is_packing_invoice' => true,
                ]);
            } elseif ($routeName === 'quotations.edit') {
                $invoice->update([
                    'is_packing_invoice' => false,
                    'is_quotation_invoice' => true,
                ]);
            } elseif ($routeName === 'b2b-invoices.edit') {
                $invoice->update([
                    'is_quotation_invoice' => false,
                    'is_b2b_invoice' => true,
                ]);
            } else {
                $invoice->update([
                    'is_holding_invoice' => false,
                    'is_packing_invoice' => false,
                    'is_quotation_invoice' => false,
                    'is_b2b_invoice' => false,
                ]);
            }

            $form = $this->get(route($routeName, $invoice));
            $form->assertOk();
            $form->assertSee('invoice-responsible', false);
            $form->assertSee('invoice-master-combobox', false);
            $form->assertSee('js-master-combobox-search', false);
            $form->assertSee('Type to filter or create…');
            $form->assertSee(route('masters.responsibles.quick-store'), false);
            $form->assertDontSee('invoice-master-add', false);
            $form->assertDontSee(route('masters.responsibles.create'), false);
            $form->assertDontSee('fa-plus', false);
        }
    }

    public function test_responsible_person_quick_store_creates_from_invoice_typeahead(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $name = 'Quick Resp '.uniqid();
        $response = $this->postJson(route('masters.responsibles.quick-store'), ['name' => $name]);
        $response->assertCreated();
        $response->assertJsonPath('name', strtoupper($name));
        $this->assertTrue(
            PharmacyResponsible::query()->where('name', strtoupper($name))->exists()
        );
    }

    public function test_credit_note_form_hides_responsible_add_icon(): void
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
            'billed_by' => $user->id,
        ]);

        $form = $this->get(route('credit-notes.edit', $invoice));
        $form->assertOk();
        $form->assertSee(route('masters.responsibles.quick-store'), false);
        $form->assertDontSee('invoice-master-add', false);
        $form->assertDontSee(route('masters.responsibles.create'), false);
    }
}
