<?php

namespace App\Services\Pharmacy;

class GstCalculator
{
    /**
     * @return array{base: float, tax: float, cgst: float, sgst: float, total: float}
     */
    public function lineTotals(float $amount, float $qty, float $discountPercent, float $taxPercent, string $gstType): array
    {
        $gross = $amount * $qty;
        $afterDiscount = $gross * (1 - ($discountPercent / 100));

        if ($gstType === 'plus') {
            $base = round($afterDiscount, 2);
            $tax = round($base * ($taxPercent / 100), 2);
            $total = round($base + $tax, 2);
        } else {
            // GST MINUS = inclusive shelf/MRP
            $total = round($afterDiscount, 2);
            $base = $taxPercent > 0 ? round($total / (1 + ($taxPercent / 100)), 2) : $total;
            $tax = round($total - $base, 2);
        }

        return [
            'base' => $base,
            'tax' => $tax,
            'cgst' => round($tax / 2, 2),
            'sgst' => round($tax / 2, 2),
            'total' => $total,
        ];
    }

    /**
     * Convenience API used by feature tests / services.
     *
     * @return array{base: float, tax: float, total: float, unit_tp: float, unit_p: float}
     */
    public function lineAmounts(
        float $mrp,
        float $qty,
        float $taxPercent,
        string $gstType = 'minus',
        float $discountPercent = 0.0,
    ): array {
        $calc = $this->lineTotals($mrp, $qty, $discountPercent, $taxPercent, $gstType);
        $unitTp = max($mrp - ($mrp * ($discountPercent / 100.0)), 0.0);

        return [
            'base' => $calc['base'],
            'tax' => $calc['tax'],
            'total' => $calc['total'],
            'unit_tp' => round($unitTp, 4),
            'unit_p' => $qty > 0 ? round($calc['base'] / $qty, 4) : round($unitTp, 4),
        ];
    }
}
