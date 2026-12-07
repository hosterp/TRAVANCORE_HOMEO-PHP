<?php

namespace App\Services\Pharmacy;

use App\Models\CustomerGroupDiscount;
use App\Models\CustomerGroupDiscountLine;
use Illuminate\Support\Collection;

/**
 * Resolves line discount % for customer / B2B invoices from Customer Group Discount
 * (Price Category → company / group / potency / packing rules).
 */
class CustomerGroupDiscountResolver
{
    /**
     * Payload embedded in CI/B2B forms for client-side autofill.
     *
     * @return array{customerGroupDiscountLines: array<string, list<array<string, mixed>>>}
     */
    public function formPayload(): array
    {
        return [
            'customerGroupDiscountLines' => $this->linesByCategory(),
        ];
    }

    /**
     * Best matching discount percent for the customer's price category and line masters.
     * When $customerDiscountId is null, infers a unique matching price category so
     * company-only rules still apply on walk-in bills.
     */
    public function resolve(
        ?int $customerDiscountId,
        ?int $companyId = null,
        ?int $groupId = null,
        ?int $potencyId = null,
        ?int $packingId = null
    ): ?float {
        $customerDiscountId = $customerDiscountId
            ?: $this->inferCategoryId($companyId, $groupId, $potencyId, $packingId);

        if (! $customerDiscountId) {
            return null;
        }

        $best = null;
        $bestScore = -1;

        $lines = CustomerGroupDiscountLine::query()
            ->whereHas('header', function ($query) use ($customerDiscountId) {
                $query->where('customer_discount_id', $customerDiscountId);
            })
            ->get();

        foreach ($lines as $line) {
            $score = $this->scoreLine($line, $companyId, $groupId, $potencyId, $packingId);
            if ($score < 0) {
                continue;
            }

            if ($score > $bestScore) {
                $best = $line;
                $bestScore = $score;
            }
        }

        if ($best === null) {
            return null;
        }

        return (float) $best->discount_percent;
    }

    /**
     * When Group Link has no match, infer Group from a unique Customer Group Discount
     * rule that already encodes company + potency + packing (+ group).
     * Same gate as Group Link: Potency + Pack + Company must be present.
     */
    public function inferGroupId(
        ?int $customerDiscountId,
        ?int $companyId = null,
        ?int $potencyId = null,
        ?int $packingId = null
    ): ?int {
        if (! $companyId || ! $potencyId || ! $packingId) {
            return null;
        }

        $customerDiscountId = $customerDiscountId
            ?: $this->inferCategoryId($companyId, null, $potencyId, $packingId);

        $query = CustomerGroupDiscountLine::query()
            ->whereNotNull('group_id');

        if ($customerDiscountId) {
            $query->whereHas('header', function ($q) use ($customerDiscountId) {
                $q->where('customer_discount_id', $customerDiscountId);
            });
        }

        $matchedGroups = [];
        foreach ($query->get() as $line) {
            if (! $this->fieldMatches($line->company_id, $companyId)) {
                continue;
            }
            if (! $this->fieldMatches($line->potency_id, $potencyId)) {
                continue;
            }
            if (! $this->fieldMatches($line->packing_id, $packingId)) {
                continue;
            }

            $matchedGroups[] = (int) $line->group_id;
        }

        $matchedGroups = array_values(array_unique($matchedGroups));

        return count($matchedGroups) === 1 ? $matchedGroups[0] : null;
    }

    /**
     * Infer price category when the invoice left Discount Category blank.
     */
    public function inferCategoryId(
        ?int $companyId = null,
        ?int $groupId = null,
        ?int $potencyId = null,
        ?int $packingId = null
    ): ?int {
        $categoryIds = CustomerGroupDiscount::query()
            ->whereHas('lines')
            ->distinct()
            ->orderBy('customer_discount_id')
            ->pluck('customer_discount_id')
            ->map(fn ($id) => (int) $id)
            ->values();

        if ($categoryIds->isEmpty()) {
            return null;
        }

        if ($categoryIds->count() === 1) {
            return $categoryIds->first();
        }

        if ($companyId === null && $groupId === null && $potencyId === null && $packingId === null) {
            return null;
        }

        $matched = [];
        foreach ($categoryIds as $categoryId) {
            $lines = CustomerGroupDiscountLine::query()
                ->whereHas('header', function ($query) use ($categoryId) {
                    $query->where('customer_discount_id', $categoryId);
                })
                ->get();

            foreach ($lines as $line) {
                if ($this->scoreLine($line, $companyId, $groupId, $potencyId, $packingId) >= 0) {
                    $matched[] = $categoryId;
                    break;
                }
            }
        }

        $matched = array_values(array_unique($matched));

        return count($matched) === 1 ? $matched[0] : null;
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function linesByCategory(): array
    {
        return CustomerGroupDiscount::query()
            ->with(['lines:id,customer_group_discount_id,company_id,group_id,potency_id,packing_id,discount_percent'])
            ->get(['id', 'customer_discount_id'])
            ->groupBy(fn (CustomerGroupDiscount $discount) => (string) $discount->customer_discount_id)
            ->map(function (Collection $headers) {
                return $headers
                    ->flatMap(fn (CustomerGroupDiscount $discount) => $discount->lines)
                    ->map(fn (CustomerGroupDiscountLine $line) => [
                        'company_id' => $line->company_id ? (int) $line->company_id : null,
                        'group_id' => $line->group_id ? (int) $line->group_id : null,
                        'potency_id' => $line->potency_id ? (int) $line->potency_id : null,
                        'packing_id' => $line->packing_id ? (int) $line->packing_id : null,
                        'discount_percent' => (float) $line->discount_percent,
                    ])
                    ->values()
                    ->all();
            })
            ->all();
    }

    private function scoreLine(
        CustomerGroupDiscountLine $line,
        ?int $companyId,
        ?int $groupId,
        ?int $potencyId,
        ?int $packingId
    ): int {
        if (! $this->fieldMatches($line->company_id, $companyId)) {
            return -1;
        }
        if (! $this->fieldMatches($line->group_id, $groupId)) {
            return -1;
        }
        if (! $this->fieldMatches($line->potency_id, $potencyId)) {
            return -1;
        }
        if (! $this->fieldMatches($line->packing_id, $packingId)) {
            return -1;
        }

        $score = 0;
        if ($line->company_id) {
            $score++;
        }
        if ($line->group_id) {
            $score++;
        }
        if ($line->potency_id) {
            $score++;
        }
        if ($line->packing_id) {
            $score++;
        }

        // Require at least one dimension on the rule, or a category-wide discount row.
        return $score;
    }

    private function fieldMatches(mixed $linkValue, ?int $selectedValue): bool
    {
        if ($linkValue === null || $linkValue === '') {
            return true;
        }

        return $selectedValue !== null && (int) $linkValue === (int) $selectedValue;
    }
}
