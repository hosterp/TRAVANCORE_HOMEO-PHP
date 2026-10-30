<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyDoctor;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DoctorMasterTest extends TestCase
{
    use DatabaseTransactions;

    public function test_master_menu_lists_creates_and_edits_doctor(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $list = $this->get(route('masters.doctors.index'));
        $list->assertOk();
        $list->assertSee('Doctor');
        $list->assertSee(route('masters.doctors.create'), false);

        $create = $this->get(route('masters.doctors.create'));
        $create->assertOk();
        $create->assertSee('Name');

        $name = 'DR '.strtoupper(uniqid());
        $store = $this->from(route('masters.doctors.create'))
            ->post(route('masters.doctors.store'), [
                'name' => $name,
            ]);

        $doctor = PharmacyDoctor::query()->where('name', $name)->first();
        $this->assertNotNull($doctor);
        $store->assertRedirect(route('masters.doctors.edit', $doctor));

        $edit = $this->get(route('masters.doctors.edit', $doctor));
        $edit->assertOk();
        $edit->assertSee($name);

        $updatedName = 'DR UPD '.strtoupper(uniqid());
        $update = $this->from(route('masters.doctors.edit', $doctor))
            ->put(route('masters.doctors.update', $doctor), [
                'name' => $updatedName,
            ]);

        $update->assertRedirect(route('masters.doctors.edit', $doctor));
        $this->assertTrue(
            PharmacyDoctor::query()->whereKey($doctor->id)->where('name', $updatedName)->exists()
        );
    }

    public function test_customer_invoice_forms_use_doctor_typeahead_create(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $doctor = PharmacyDoctor::query()->create([
            'name' => 'DR FORM '.uniqid(),
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'pharmacy_doctor_id' => $doctor->id,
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
            $form->assertSee('invoice-doctor', false);
            $form->assertSee('invoice-doctor-search', false);
            $form->assertSee('invoice-master-combobox', false);
            $form->assertSee('js-master-combobox-search', false);
            $form->assertSee('Type to filter or create…');
            $form->assertSee(route('masters.doctors.quick-store'), false);
            $form->assertDontSee('invoice-master-add', false);
        }
    }

    public function test_doctor_quick_store_creates_from_invoice_typeahead(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $name = 'Quick Doctor '.uniqid();
        $response = $this->postJson(route('masters.doctors.quick-store'), ['name' => $name]);
        $response->assertCreated();
        $response->assertJsonPath('name', strtoupper($name));
        $this->assertTrue(
            PharmacyDoctor::query()->where('name', strtoupper($name))->exists()
        );
    }

    public function test_pharmacy_layout_links_doctor_master(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('customer-invoices.index'));
        $response->assertOk();
        $response->assertSee(route('masters.doctors.index'), false);
        $response->assertSee('>Doctor</a>', false);
    }
}
