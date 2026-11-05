<?php

namespace App\Http\Controllers\Master\Concerns;

use Illuminate\Database\Eloquent\Model;

trait NamesSortedPager
{
    /**
     * Prev/next/position for name+id ordered masters without loading every id.
     *
     * @return array{position: int, total: int, prevId: int|null, nextId: int|null}
     */
    protected function pagerForNamed(Model $item): array
    {
        $query = $item->newQuery();
        $total = (clone $query)->count();

        if (! $item->exists) {
            return [
                'position' => 0,
                'total' => $total,
                'prevId' => null,
                'nextId' => null,
            ];
        }

        $name = (string) $item->getAttribute('name');
        $id = (int) $item->getKey();

        $position = (clone $query)
            ->where(function ($q) use ($name, $id): void {
                $q->where('name', '<', $name)
                    ->orWhere(function ($inner) use ($name, $id): void {
                        $inner->where('name', $name)->where('id', '<=', $id);
                    });
            })
            ->count();

        $prevId = (clone $query)
            ->where(function ($q) use ($name, $id): void {
                $q->where('name', '<', $name)
                    ->orWhere(function ($inner) use ($name, $id): void {
                        $inner->where('name', $name)->where('id', '<', $id);
                    });
            })
            ->orderByDesc('name')
            ->orderByDesc('id')
            ->value('id');

        $nextId = (clone $query)
            ->where(function ($q) use ($name, $id): void {
                $q->where('name', '>', $name)
                    ->orWhere(function ($inner) use ($name, $id): void {
                        $inner->where('name', $name)->where('id', '>', $id);
                    });
            })
            ->orderBy('name')
            ->orderBy('id')
            ->value('id');

        return [
            'position' => $position,
            'total' => $total,
            'prevId' => $prevId !== null ? (int) $prevId : null,
            'nextId' => $nextId !== null ? (int) $nextId : null,
        ];
    }
}
