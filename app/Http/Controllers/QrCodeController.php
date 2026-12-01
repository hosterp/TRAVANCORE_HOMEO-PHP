<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves invoice QR images from the app instead of letting the print page call an
 * external QR host, which failed on browsers/networks without access to it.
 */
class QrCodeController extends Controller
{
    private const CACHE_DIR = 'qr-codes';

    public function show(Request $request): BinaryFileResponse
    {
        $data = trim((string) $request->query('data', ''));
        abort_if($data === '' || mb_strlen($data) > 400, 404);

        $disk = Storage::disk('local');
        $path = self::CACHE_DIR.'/'.sha1($data).'.png';

        if (! $disk->exists($path)) {
            $response = Http::timeout(6)->get('https://api.qrserver.com/v1/create-qr-code/', [
                'size' => '180x180',
                'data' => $data,
            ]);

            abort_unless($response->successful() && strlen($response->body()) > 0, 404);
            $disk->put($path, $response->body());
        }

        return response()->file($disk->path($path), [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=31536000',
        ]);
    }
}
