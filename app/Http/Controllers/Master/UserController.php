<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = User::query()
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.$q.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('pharmacy.masters.users.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.users.form', $this->formData(new User));
    }

    public function store(Request $request): RedirectResponse
    {
        $item = User::query()->create($this->validated($request));

        return redirect()
            ->route('masters.users.edit', $item)
            ->with('success', 'User created.');
    }

    public function edit(User $user): View
    {
        return view('pharmacy.masters.users.form', $this->formData($user));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $user->update($this->validated($request, $user));

        return redirect()
            ->route('masters.users.edit', $user)
            ->with('success', 'User updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_if(auth()->id() === $user->id, 403, 'You cannot delete your own account.');

        $user->delete();

        return redirect()
            ->route('masters.users.index')
            ->with('success', 'User deleted.');
    }

    /**
     * @return array{item: User, position: int|null, total: int, prevId: int|null, nextId: int|null}
     */
    private function formData(User $item): array
    {
        $ids = User::query()->orderBy('name')->orderBy('id')->pluck('id')->all();
        $index = $item->exists ? array_search($item->id, $ids, true) : false;

        return [
            'item' => $item,
            'position' => $index === false ? null : $index + 1,
            'total' => count($ids),
            'prevId' => ($index !== false && $index > 0) ? $ids[$index - 1] : null,
            'nextId' => ($index !== false && $index < count($ids) - 1) ? $ids[$index + 1] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $isUpdate = $user !== null;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'password' => [
                $isUpdate ? 'nullable' : 'required',
                'confirmed',
                Password::min(8),
            ],
            'staff_password' => ['nullable', 'string', 'min:4', 'max:255'],
        ]);

        $data['email'] = strtolower(trim((string) $data['email']));

        if ($isUpdate && blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        if (array_key_exists('staff_password', $data) && blank($data['staff_password'])) {
            unset($data['staff_password']);
        }

        return $data;
    }
}
