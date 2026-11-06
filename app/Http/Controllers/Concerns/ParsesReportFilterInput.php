<?php

namespace App\Http\Controllers\Concerns;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

trait ParsesReportFilterInput
{
    protected function parseFlexibleDate(mixed $value): ?string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'd/m/y', 'd-m-y'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $raw);
                if ($parsed !== false) {
                    return $parsed->toDateString();
                }
            } catch (\Throwable) {
                // try next format
            }
        }

        try {
            return Carbon::parse($raw)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    protected function resolveMasterId(mixed $value, string $modelClass): ?int
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return null;
        }
        if (ctype_digit($raw)) {
            $id = (int) $raw;

            return $modelClass::query()->whereKey($id)->exists() ? $id : null;
        }

        $match = $modelClass::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($raw)])
            ->value('id');

        return $match ? (int) $match : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $keys
     */
    protected function normalizeReportDates(array &$data, array $keys): void
    {
        foreach ($keys as $key) {
            $data[$key] = $this->parseFlexibleDate($data[$key] ?? null);
        }
    }
}
