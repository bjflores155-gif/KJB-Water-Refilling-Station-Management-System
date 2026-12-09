<?php

namespace App\Http\Controllers;

use App\Models\InventoryTransaction;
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
        $q = trim((string) $request->query('q'));

        $users = User::query()
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%")))
            ->when(in_array($request->query('role'), ['admin', 'employee'], true), fn ($x) => $x->where('role', $request->query('role')))
            ->when($request->query('status') === 'active', fn ($x) => $x->where('is_active', true))
            ->when($request->query('status') === 'disabled', fn ($x) => $x->where('is_active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        return view('users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $data['role'],
            'is_active' => $request->boolean('is_active'),
            'password' => $data['password'],
        ]);

        return redirect()->route('users.index')->with('success', "{$user->name} added as {$user->role}.");
    }

    public function edit(User $user): View
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate($this->rules($user));
        $active = $request->boolean('is_active');

        // An admin can't lock themselves out.
        if ($user->id === $request->user()->id && ($data['role'] !== User::ROLE_ADMIN || ! $active)) {
            return back()->withInput()->withErrors(['role' => "You can't remove your own admin access or disable your own account."]);
        }

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $data['role'],
            'is_active' => $active,
        ]);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        return redirect()->route('users.index')->with('success', "{$user->name} saved.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', "You can't delete your own account.");
        }

        $hasHistory = $user->orders()->exists()
            || $user->payments()->exists()
            || InventoryTransaction::where('user_id', $user->id)->exists();

        if ($hasHistory) {
            return back()->with('error', "{$user->name} has recorded orders, payments or stock changes. Disable the account instead so the history stays accurate.");
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Account deleted.');
    }

    private function rules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_EMPLOYEE])],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ];
    }
}
