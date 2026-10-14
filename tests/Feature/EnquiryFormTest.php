<?php

namespace Tests\Feature;

use App\Models\PharmacyCustomer;
use App\Models\PharmacyEnquiry;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\User;
use Tests\TestCase;

class EnquiryFormTest extends TestCase
{
    public function test_create_opens_odoo_style_enquiry_form(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('enquiries.create'));
        $enquiry = PharmacyEnquiry::query()->latest('id')->first();
        $this->assertNotNull($enquiry);
        $response->assertRedirect(route('enquiries.edit', $enquiry));

        $form = $this->followRedirects($response);
        $form->assertOk();
        $form->assertSee('Enquiry /');
        $form->assertSee('enq-status-pill', false);
        $form->assertSee('Draft');
        $form->assertSee('Order');
        $form->assertSee('Purchased');
        $form->assertSee('Print Excel');
        $form->assertSee('Print PDF');
        $form->assertSee('>Date</label>', false);
        $form->assertSee('>Customer</label>', false);
        $form->assertSee('Phone Number');
        $form->assertSee('Address');
        $form->assertSee('>Medicine</th>', false);
        $form->assertSee('>Group</th>', false);
        $form->assertSee('>Potency</th>', false);
        $form->assertSee('>Packing</th>', false);
        $form->assertSee('Quantity');
        $form->assertSee('Add a line');
        $form->assertSee('enquiry-form', false);
        $form->assertSee('enq-field-date', false);
        $form->assertSee('enq-field-customer', false);
    }

    public function test_save_order_and_print_excel_flow(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Enquiry Customer '.uniqid(),
            'mobile' => '9876543210',
            'address' => 'Kochi',
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'Enquiry Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Enquiry Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => '30C']);
        $packing = PharmacyPacking::query()->create(['name' => '10ml']);

        $enquiry = PharmacyEnquiry::query()->create([
            'enquiry_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $this->put(route('enquiries.update', $enquiry), [
            'enquiry_date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'phone_number' => '',
            'address' => '',
            'lines' => [[
                'medicine_id' => $medicine->id,
                'group_id' => $group->id,
                'potency_id' => $potency->id,
                'packing_id' => $packing->id,
                'quantity' => 2,
            ]],
        ])->assertRedirect(route('enquiries.edit', $enquiry));

        $enquiry->refresh();
        $this->assertSame($customer->id, (int) $enquiry->pharmacy_customer_id);
        $this->assertSame('9876543210', $enquiry->phone_number);
        $this->assertSame('Kochi', $enquiry->address);
        $this->assertSame(1, $enquiry->lines()->count());

        $this->post(route('enquiries.order', $enquiry))
            ->assertRedirect(route('enquiries.edit', $enquiry));
        $this->assertSame('order', $enquiry->fresh()->state);

        $excel = $this->get(route('enquiries.print-excel', $enquiry));
        $excel->assertOk();
        $this->assertStringContainsString('text/csv', (string) $excel->headers->get('content-type'));

        $pdf = $this->get(route('enquiries.print-pdf', $enquiry));
        $pdf->assertOk();
        $pdf->assertSee('TRAVANCORE HOMEO MEDICALS');
        $pdf->assertSee($medicine->name);
    }
}
