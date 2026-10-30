<?php

namespace App\Http\Controllers\Master\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait QuickStoresByName
{
    /**
     * Quick-create a name-only master record from an invoice typeahead.
     *
     * @param  class-string<Model>  $modelClass
     * @param  array<string, mixed>  $extraAttributes
     */
    protected function quickStoreNamed(
        Request $request,
        string $modelClass,
        string $table,
        string $label,
        array $extraAttributes = [],
    ): JsonResponse {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique($table, 'name')],
        ]);

        $name = trim($data['name']);
        $exists = $modelClass::query()
            ->whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => 'The '.$label.' name has already been taken.',
            ]);
        }

        /** @var Model $item */
        $item = $modelClass::query()->create(array_merge(['name' => $name], $extraAttributes));

        return response()->json([
            'id' => $item->getKey(),
            'name' => $item->getAttribute('name'),
        ], 201);
    }
}
