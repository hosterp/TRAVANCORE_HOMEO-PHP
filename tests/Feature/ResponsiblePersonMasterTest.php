<?php

namespace Tests\Feature;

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

        $name = 'Resp '.uniqid();
        $store = $this->post(route('masters.responsibles.store'), [
            'name' => $name,
            'mobile' => '9876543210',
            'email' => 'resp@example.com',
            'address' => 'Clinic desk',
        ]);

        $person = PharmacyResponsible::query()->where('name', $name)->first();
        $this->assertNotNull($person);
        $store->assertRedirect(route('masters.responsibles.edit', $person));

        $invoiceForm = $this->followingRedirects()->get(route('customer-invoices.create'));
        $invoiceForm->assertOk();
        $invoiceForm->assertSee($name);
        $invoiceForm->assertSee('invoice-responsible', false);
        $invoiceForm->assertSee(route('masters.responsibles.create'), false);
    }
}
