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
            $form->assertDontSee('invoice-master-add', false);
            $form->assertDontSee(route('masters.responsibles.create'), false);
            $form->assertDontSee('fa-plus', false);

            // Packing slips: filter existing responsibles only (no quick-create).
            if ($routeName === 'packing-slips.edit') {
                $form->assertDontSee('Type to filter', false);
                $form->assertDontSee('data-create-url="'.route('masters.responsibles.quick-store').'"', false);
            } else {
                $form->assertDontSee('Type to filter', false);
                $form->assertSee(route('masters.responsibles.quick-store'), false);
            }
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

    public function test_duplicate_responsible_person_name_is_rejected_on_save(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        PharmacyResponsible::query()->create([
            'name' => 'sasikumar',
            'mobile' => '9000000001',
        ]);

        $exact = $this->from(route('masters.responsibles.create'))
            ->post(route('masters.responsibles.store'), [
                'name' => 'sasikumar',
                'mobile' => '9000000002',
            ]);
        $exact->assertRedirect(route('masters.responsibles.create'));
        $exact->assertSessionHasErrors(['name']);

        $caseVariant = $this->from(route('masters.responsibles.create'))
            ->post(route('masters.responsibles.store'), [
                'name' => 'SasiKumar',
                'mobile' => '9000000003',
            ]);
        $caseVariant->assertRedirect(route('masters.responsibles.create'));
        $caseVariant->assertSessionHasErrors(['name']);

        $this->assertSame(
            1,
            PharmacyResponsible::query()->whereRaw('LOWER(name) = ?', ['sasikumar'])->count()
        );
    }

    public function test_updating_responsible_person_allows_same_name_on_same_record(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $person = PharmacyResponsible::query()->create([
            'name' => 'sasikumar',
            'mobile' => '9000000010',
            'address' => 'Desk A',
        ]);

        $other = PharmacyResponsible::query()->create([
            'name' => 'Other Resp '.uniqid(),
        ]);

        $ok = $this->from(route('masters.responsibles.edit', $person))
            ->put(route('masters.responsibles.update', $person), [
                'name' => 'sasikumar',
                'mobile' => '9000000011',
                'address' => 'Desk B',
            ]);
        $ok->assertRedirect(route('masters.responsibles.edit', $person));
        $ok->assertSessionHasNoErrors();
        // ForceUppercaseInput middleware stores master text fields in uppercase.
        $this->assertSame('DESK B', $person->fresh()->address);

        $dup = $this->from(route('masters.responsibles.edit', $other))
            ->put(route('masters.responsibles.update', $other), [
                'name' => 'SASIKUMAR',
            ]);
        $dup->assertRedirect(route('masters.responsibles.edit', $other));
        $dup->assertSessionHasErrors(['name']);
    }

    public function test_quick_store_rejects_duplicate_responsible_person_name(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        PharmacyResponsible::query()->create(['name' => 'sasikumar']);

        $response = $this->postJson(route('masters.responsibles.quick-store'), [
            'name' => 'SasiKumar',
        ]);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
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
        $form->assertDontSee('Type to filter', false);
        $form->assertDontSee('data-create-url="'.route('masters.responsibles.quick-store').'"', false);
        $form->assertDontSee('invoice-master-add', false);
        $form->assertDontSee(route('masters.responsibles.create'), false);
    }
}
