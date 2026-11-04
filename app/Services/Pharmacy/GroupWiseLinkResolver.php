<?php

namespace App\Services\Pharmacy;

use App\Models\PharmacyGroup;
use App\Models\PharmacyGroupPotencyLink;
use App\Models\PharmacyGroupProductLink;
use App\Models\PharmacyMedicine;
use Illuminate\Support\Collection;

/**
 * Resolves Group / Tax / HSN for supplier and customer invoice lines from Group master
 * "Group Link" (product-wise) and "Potency Link" rows — same rules as the SI/CI form JS.
 *
 * Priority: product link → potency link → group header.
 * When a product link matches but leaves tax/HSN blank, potency link fills those gaps
 * before falling back to the group header.
 */
class GroupWiseLinkResolver
{
    /**
     * Payload embedded in SI/CI forms for client-side autofill.
     *
     * @return array{
     *     groupProductLinks: array<string, list<array<string, mixed>>>,
     *     groupPotencyLinks: array<string, list<array<string, mixed>>>,
     *     groupHsns: array<int|string, mixed>,
     *     groupTaxes: array<int|string, mixed>
     * }
     */
    public function formPayload(): array
    {
        $groups = PharmacyGroup::query()->get(['id', 'hsn', 'tax']);

        return [
            'groupProductLinks' => $this->productLinksByGroup(),
            'groupPotencyLinks' => $this->potencyLinksByGroup(),
            'groupHsns' => $groups->pluck('hsn', 'id')->all(),
            'groupTaxes' => $groups->pluck('tax', 'id')->all(),
        ];
    }

    /**
     * @return array{group_id: int|null, tax: float|null, hsn: string|null}
     */
    public function resolve(
        ?int $medicineId,
        ?int $potencyId = null,
        ?int $packingId = null,
        ?int $companyId = null,
        ?int $preferredGroupId = null
    ): array {
        $preferredGroupId = $preferredGroupId
            ?: $this->medicineGroupId($medicineId);

        $productMatch = $this->bestProductLink(
            $medicineId,
            $potencyId,
            $packingId,
            $companyId,
            $preferredGroupId
        );

        $potencyMatch = $this->bestPotencyLink(
            $potencyId,
            $preferredGroupId ?: ($productMatch['group_id'] ?? null)
        );

        if ($productMatch !== null) {
            return $this->valuesFromProductLink($productMatch, $potencyMatch);
        }

        if ($potencyMatch !== null) {
            return $this->valuesFromPotencyLink($potencyMatch);
        }

        if ($preferredGroupId) {
            $group = PharmacyGroup::query()->find($preferredGroupId);

            return [
                'group_id' => $preferredGroupId,
                'tax' => $group !== null ? (float) $group->tax : null,
                'hsn' => $group?->hsn,
            ];
        }

        return [
            'group_id' => null,
            'tax' => null,
            'hsn' => null,
        ];
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function productLinksByGroup(): array
    {
        return PharmacyGroupProductLink::query()
            ->whereNotNull('medicine_id')
            ->get([
                'pharmacy_group_id',
                'medicine_id',
                'potency_id',
                'packing_id',
                'company_id',
                'tax',
                'hsn',
            ])
            ->groupBy(fn (PharmacyGroupProductLink $link) => (string) $link->pharmacy_group_id)
            ->map(fn (Collection $links) => $links->map(fn (PharmacyGroupProductLink $link) => [
                'pharmacy_group_id' => (int) $link->pharmacy_group_id,
                'medicine_id' => (int) $link->medicine_id,
                'potency_id' => $link->potency_id ? (int) $link->potency_id : null,
                'packing_id' => $link->packing_id ? (int) $link->packing_id : null,
                'company_id' => $link->company_id ? (int) $link->company_id : null,
                'tax' => $link->tax,
                'hsn' => $link->hsn,
            ])->values()->all())
            ->all();
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function potencyLinksByGroup(): array
    {
        return PharmacyGroupPotencyLink::query()
            ->whereNotNull('potency_id')
            ->get([
                'pharmacy_group_id',
                'potency_id',
                'tax',
                'hsn',
            ])
            ->groupBy(fn (PharmacyGroupPotencyLink $link) => (string) $link->pharmacy_group_id)
            ->map(fn (Collection $links) => $links->map(fn (PharmacyGroupPotencyLink $link) => [
                'pharmacy_group_id' => (int) $link->pharmacy_group_id,
                'potency_id' => (int) $link->potency_id,
                'tax' => $link->tax,
                'hsn' => $link->hsn,
            ])->values()->all())
            ->all();
    }

    private function medicineGroupId(?int $medicineId): ?int
    {
        if (! $medicineId) {
            return null;
        }

        $groupId = PharmacyMedicine::query()->whereKey($medicineId)->value('pharmacy_group_id');

        return $groupId ? (int) $groupId : null;
    }

    /**
     * @return array{link: PharmacyGroupProductLink, group_id: int}|null
     */
    private function bestProductLink(
        ?int $medicineId,
        ?int $potencyId,
        ?int $packingId,
        ?int $companyId,
        ?int $preferredGroupId
    ): ?array {
        if (! $medicineId) {
            return null;
        }

        $best = null;
        $bestScore = -1;

        $links = PharmacyGroupProductLink::query()
            ->where('medicine_id', $medicineId)
            ->get();

        foreach ($links as $link) {
            $score = $this->scoreProductLink($link, $potencyId, $packingId, $companyId);
            if ($score < 0) {
                continue;
            }

            $groupId = (int) $link->pharmacy_group_id;
            if (
                $score > $bestScore
                || ($score === $bestScore && $preferredGroupId && $groupId === $preferredGroupId)
            ) {
                $best = ['link' => $link, 'group_id' => $groupId];
                $bestScore = $score;
            }
        }

        return $best;
    }

    private function scoreProductLink(
        PharmacyGroupProductLink $link,
        ?int $potencyId,
        ?int $packingId,
        ?int $companyId
    ): int {
        if (! $this->fieldMatches($link->potency_id, $potencyId)) {
            return -1;
        }
        if (! $this->fieldMatches($link->packing_id, $packingId)) {
            return -1;
        }
        if (! $this->fieldMatches($link->company_id, $companyId)) {
            return -1;
        }

        $score = 1;
        if ($link->potency_id) {
            $score++;
        }
        if ($link->packing_id) {
            $score++;
        }
        if ($link->company_id) {
            $score++;
        }

        return $score;
    }

    private function fieldMatches(mixed $linkValue, ?int $selectedValue): bool
    {
        if ($linkValue === null || $linkValue === '') {
            return true;
        }

        return (int) $linkValue === (int) ($selectedValue ?? 0) && $selectedValue !== null;
    }

    /**
     * @return array{link: PharmacyGroupPotencyLink, group_id: int}|null
     */
    private function bestPotencyLink(?int $potencyId, ?int $preferredGroupId): ?array
    {
        if (! $potencyId) {
            return null;
        }

        $query = PharmacyGroupPotencyLink::query()->where('potency_id', $potencyId);
        if ($preferredGroupId) {
            $preferred = (clone $query)->where('pharmacy_group_id', $preferredGroupId)->first();
            if ($preferred) {
                return [
                    'link' => $preferred,
                    'group_id' => (int) $preferred->pharmacy_group_id,
                ];
            }
        }

        $link = $query->first();
        if (! $link) {
            return null;
        }

        return [
            'link' => $link,
            'group_id' => (int) $link->pharmacy_group_id,
        ];
    }

    /**
     * @param  array{link: PharmacyGroupProductLink, group_id: int}  $match
     * @param  array{link: PharmacyGroupPotencyLink, group_id: int}|null  $potencyMatch
     * @return array{group_id: int, tax: float|null, hsn: string|null}
     */
    private function valuesFromProductLink(array $match, ?array $potencyMatch = null): array
    {
        $link = $match['link'];
        $group = PharmacyGroup::query()->find($match['group_id']);
        $tax = (float) ($link->tax ?? 0);
        if ($tax <= 0 && $potencyMatch !== null) {
            $tax = (float) ($potencyMatch['link']->tax ?? 0);
        }
        if ($tax <= 0) {
            $tax = $group !== null ? (float) $group->tax : null;
        }

        $hsn = filled($link->hsn) ? (string) $link->hsn : null;
        if (! filled($hsn) && $potencyMatch !== null && filled($potencyMatch['link']->hsn ?? null)) {
            $hsn = (string) $potencyMatch['link']->hsn;
        }
        if (! filled($hsn)) {
            $hsn = $group?->hsn;
        }

        return [
            'group_id' => $match['group_id'],
            'tax' => $tax,
            'hsn' => $hsn,
        ];
    }

    /**
     * @param  array{link: PharmacyGroupPotencyLink, group_id: int}  $match
     * @return array{group_id: int, tax: float|null, hsn: string|null}
     */
    private function valuesFromPotencyLink(array $match): array
    {
        $link = $match['link'];
        $group = PharmacyGroup::query()->find($match['group_id']);
        $tax = (float) ($link->tax ?? 0);
        if ($tax <= 0) {
            $tax = $group !== null ? (float) $group->tax : null;
        }
        $hsn = filled($link->hsn) ? (string) $link->hsn : ($group?->hsn);

        return [
            'group_id' => $match['group_id'],
            'tax' => $tax,
            'hsn' => $hsn,
        ];
    }
}
