<?php

namespace App\Support;

class IndianGst
{
    public const REGEX = '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/';

    public static function normalize(?string $gst): string
    {
        return strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string) $gst) ?? '');
    }

    public static function isValid(?string $gst): bool
    {
        $normalized = self::normalize($gst);

        return $normalized !== '' && (bool) preg_match(self::REGEX, $normalized);
    }
}
