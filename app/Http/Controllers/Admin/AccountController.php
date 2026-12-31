<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PasswordRules;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function __invoke(): Response
    {
        $accounts = User::query()
            ->whereIn('role', [User::ROLE_KARYAWAN, User::ROLE_USER])
            ->latest('id')
            ->get(['id', 'name', 'email', 'role', 'is_active'])
            ->map(fn (User $account) => [
                'id' => $account->id,
                'name' => $account->name,
                'email' => $account->email,
                'role' => $account->role,
                'is_active' => (bool) $account->is_active,
            ])
            ->values();

        return Inertia::render('SuperAdmin/KelolaAkun', [
            'accounts' => $accounts,
        ]);
    }

    /**
     * Create a user or employee account directly from the Super Admin panel.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge(array_filter([
            'name' => is_string($request->input('name')) ? trim($request->input('name')) : null,
            'email' => is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) : null,
        ], fn ($value) => $value !== null));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'role' => ['required', 'string', Rule::in([User::ROLE_USER, User::ROLE_KARYAWAN])],
            'password' => PasswordRules::rules(),
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email sudah terdaftar.',
            'role.required' => 'Role akun wajib dipilih.',
            'role.in' => 'Role hanya dapat berupa user atau karyawan.',
            ...PasswordRules::messages(),
        ]);

        $account = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);
        $account->role = $validated['role'];
        $account->is_active = array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true;
        $account->email_verified_at = now();
        $account->save();

        $roleLabel = $account->role === User::ROLE_KARYAWAN ? 'Karyawan' : 'User';

        return back()->with('success', "Akun {$roleLabel} {$account->name} berhasil dibuat.");
    }

    /**
     * Permanently delete multiple user or employee accounts at once.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
        ]);

        $deleted = User::query()
            ->whereIn('id', $validated['ids'])
            ->whereIn('role', [User::ROLE_KARYAWAN, User::ROLE_USER])
            ->delete();

        return back()->with('success', "{$deleted} akun dihapus permanen.");
    }

    /**
     * Permanently delete a user or employee account.
     */
    public function destroy(User $account): RedirectResponse
    {
        abort_unless($this->isManageableRole($account), 404);

        $name = $account->name;
        $account->delete();

        return back()->with('success', "Akun {$name} dihapus permanen.");
    }

    private function isManageableRole(User $account): bool
    {
        return in_array($account->role, [User::ROLE_KARYAWAN, User::ROLE_USER], true);
    }
}
