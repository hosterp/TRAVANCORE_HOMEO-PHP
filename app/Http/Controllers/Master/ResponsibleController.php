<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\NamesSortedPager;
use App\Http\Controllers\Master\Concerns\QuickStoresByName;
use App\Models\PharmacyResponsible;
use App\Support\PharmacyMasterOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ResponsibleController extends Controller
{
    use NamesSortedPager;
    use QuickStoresByName;

    /**
     * Quick-create from invoice Responsible typeahead.
     */
    public function quickStore(Request $request): JsonResponse
    {
        return $this->quickStoreNamed($request, PharmacyResponsible::class, 'pharmacy_responsibles', 'responsible person');
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = PharmacyResponsible::query()
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.$q.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('mobile', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('pharmacy.masters.responsibles.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.responsibles.form', $this->formData(new PharmacyResponsible));
    }

    public function store(Request $request): RedirectResponse
    {
        $item = PharmacyResponsible::create($this->validated($request));
        PharmacyMasterOptions::forgetAll();

        return redirect()
            ->route('masters.responsibles.edit', $item)
            ->with('success', 'Responsible person created.');
    }

    public function edit(PharmacyResponsible $responsible): View
    {
        return view('pharmacy.masters.responsibles.form', $this->formData($responsible));
    }

    public function update(Request $request, PharmacyResponsible $responsible): RedirectResponse
    {
        $responsible->update($this->validated($request, $responsible->id));
        PharmacyMasterOptions::forgetAll();

        return redirect()
            ->route('masters.responsibles.edit', $responsible)
            ->with('success', 'Responsible person updated.');
    }

    public function destroy(PharmacyResponsible $responsible): RedirectResponse
    {
        $responsible->delete();
        PharmacyMasterOptions::forgetAll();

        return redirect()
            ->route('masters.responsibles.index')
            ->with('success', 'Responsible person deleted.');
    }

    /**
     * @return array{item: PharmacyResponsible, position: int|null, total: int, prevId: int|null, nextId: int|null}
     */
    private function formData(PharmacyResponsible $item): array
    {
        $pager = $this->pagerForNamed($item);

        return [
            'item' => $item,
            'position' => $item->exists ? $pager['position'] : null,
            'total' => $pager['total'],
            'prevId' => $pager['prevId'],
            'nextId' => $pager['nextId'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('pharmacy_responsibles', 'name')->ignore($ignoreId),
            ],
            'mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);

        $data['name'] = trim((string) $data['name']);
        $exists = PharmacyResponsible::query()
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->whereRaw('LOWER(name) = ?', [strtolower($data['name'])])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => 'The responsible person name has already been taken.',
            ]);
        }

        unset($data['photo'], $data['photo_path']);

        $upload = $request->file('photo');
        if ($upload && $upload->isValid()) {
            $storedPath = $upload->store('responsibles', 'public');
            if ($storedPath) {
                $responsible = $ignoreId ? PharmacyResponsible::query()->find($ignoreId) : null;
                $previous = $responsible?->photo_path;
                $data['photo_path'] = $storedPath;
                if (
                    $previous
                    && $previous !== $storedPath
                    && ! str_starts_with((string) $previous, 'http')
                ) {
                    Storage::disk('public')->delete($previous);
                }
            }
        }

        return $data;
    }
}
