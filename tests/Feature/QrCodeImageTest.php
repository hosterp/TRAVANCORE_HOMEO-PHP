<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QrCodeImageTest extends TestCase
{
    private function staffUser(): User
    {
        return User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
    }

    private function pngBytes(): string
    {
        return base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );
    }

    public function test_invoice_qr_is_served_by_the_app_and_cached(): void
    {
        Storage::fake('local');
        Http::fake([
            'api.qrserver.com/*' => Http::response($this->pngBytes(), 200, ['Content-Type' => 'image/png']),
        ]);

        $this->actingAs($this->staffUser());

        $data = 'R0001|2026-12-01|100.00';
        $url = route('qr-code.show', ['data' => $data]);

        $first = $this->get($url);
        $first->assertOk();
        $this->assertSame('image/png', $first->headers->get('content-type'));
        $this->assertSame(
            $this->pngBytes(),
            Storage::disk('local')->get('qr-codes/'.sha1($data).'.png')
        );

        // Cached now: a second view must not need the external host again.
        Http::fake(['api.qrserver.com/*' => Http::response('', 500)]);
        $second = $this->get($url);
        $second->assertOk();
        $this->assertSame('image/png', $second->headers->get('content-type'));
    }

    public function test_qr_without_data_is_not_found(): void
    {
        $this->actingAs($this->staffUser());

        $this->get(route('qr-code.show'))->assertNotFound();
    }
}
