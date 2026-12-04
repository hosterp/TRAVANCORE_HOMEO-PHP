<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceUppercaseInput
{
    /**
     * Request keys that must keep their original casing.
     *
     * @var list<string>
     */
    private const SKIP_KEYS = [
        '_token',
        '_method',
        '_action',
        // Internal navigation paths must keep lowercase route segments.
        'nav_after_save',
        'redirect_to',
        'email',
        'work_email',
        'private_email',
        'password',
        'password_confirmation',
        'current_password',
        'staff_password',
        // Enum / machine values must keep their original casing for validation.
        'type',
        'discount_type',
        'state',
        'supplier_state',
        'status',
        'timer_status',
        'action',
        'after_action',
        'mode',
        'transfer_mode',
        'method',
        'gst_type',
        'payment_mode',
        'customer_type',
        // Multi-office DB keys must stay lowercase for config / validation.
        'office',
        'office_key',
        'from_office_key',
        'to_office_key',
        // ISO timer stamps / JSON must keep original casing.
        'timer_started_at',
        'timer_ended_at',
        'timer_breaks_json',
        // Product QR / barcode payloads keep UUID casing for stock lookup.
        'qr_data',
        'uid',
        'line_uid',
        // Bank / code / date fields — not person/product names; keep user casing.
        'branch',
        'cheque_branch',
        'ifsc',
        'cheque_ifsc',
        'cheque_no',
        'phone',
        'phone_no',
        'mobile',
        'gst_no',
        'hsn',
        'hsn_code',
        'mfg',
        'exp',
        'mfd_date',
        'exp_date',
    ];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            return $next($request);
        }

        $request->replace($this->transform($request->all()));

        return $next($request);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function transform(array $input): array
    {
        $result = [];

        foreach ($input as $key => $value) {
            $result[$key] = $this->transformValue($value, is_string($key) ? $key : null);
        }

        return $result;
    }

    private function transformValue(mixed $value, ?string $key): mixed
    {
        if (is_array($value)) {
            return $this->transform($value);
        }

        if (! is_string($value)) {
            return $value;
        }

        if ($key !== null && $this->isEmailKey($key)) {
            // Emails stay lowercase so login / mail delivery stay case-stable.
            return mb_strtolower($value);
        }

        if ($key !== null && $this->shouldSkip($key)) {
            return $value;
        }

        return mb_strtoupper($value);
    }

    private function shouldSkip(string $key): bool
    {
        $normalized = strtolower($key);

        if (in_array($normalized, self::SKIP_KEYS, true)) {
            return true;
        }

        if ($this->isEmailKey($key)) {
            return true;
        }

        return str_ends_with($normalized, '_password');
    }

    private function isEmailKey(string $key): bool
    {
        $normalized = strtolower($key);

        return $normalized === 'email' || str_ends_with($normalized, '_email');
    }
}
