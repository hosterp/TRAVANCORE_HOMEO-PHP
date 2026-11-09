<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Support\PharmacyMasterOptions;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Live id/name option lists for invoice master typeaheads (refresh without full page reload).
 */
class MasterOptionsController extends Controller
{
    /**
     * @var list<string>
     */
    public const TYPES = [
        'doctors',
        'responsibles',
        'medicines',
        'potencies',
        'packings',
        'companies',
        'groups',
        'racks',
        'suppliers',
    ];

    public function __invoke(string $type): JsonResponse
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new NotFoundHttpException('Unknown master options type.');
        }

        $items = match ($type) {
            'doctors' => PharmacyMasterOptions::doctors()
                ->map(fn ($row) => ['id' => $row->id, 'name' => $row->name]),
            'responsibles' => PharmacyMasterOptions::responsibles()
                ->map(fn ($row) => ['id' => $row->id, 'name' => $row->name]),
            'medicines' => PharmacyMasterOptions::sellableMedicines()
                ->map(fn ($row) => [
                    'id' => $row->id,
                    'name' => $row->name,
                    'pharmacy_group_id' => $row->pharmacy_group_id,
                ]),
            'potencies' => PharmacyMasterOptions::potencies()
                ->map(fn ($row) => ['id' => $row->id, 'name' => $row->name]),
            'packings' => PharmacyMasterOptions::packings()
                ->map(fn ($row) => ['id' => $row->id, 'name' => $row->name]),
            'companies' => PharmacyMasterOptions::companies()
                ->map(fn ($row) => ['id' => $row->id, 'name' => $row->name]),
            'groups' => PharmacyMasterOptions::groups()
                ->map(fn ($row) => ['id' => $row->id, 'name' => $row->name]),
            'racks' => PharmacyMasterOptions::racks()
                ->map(fn ($row) => ['id' => $row->id, 'name' => $row->name]),
            'suppliers' => PharmacyMasterOptions::suppliers()
                ->map(fn ($row) => [
                    'id' => $row->id,
                    'name' => $row->name,
                    'address' => $row->address ?? '',
                ]),
        };

        return response()->json([
            'items' => $items->values()->all(),
        ]);
    }
}
