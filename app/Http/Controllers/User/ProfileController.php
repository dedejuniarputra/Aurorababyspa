<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile page.
     */
    public function edit(): Response
    {
        return Inertia::render('User/Profile');
    }

    /**
     * Update the authenticated user's profile, child info, and avatar.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'min:9', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'child_name' => ['required', 'string', 'max:255'],
            'child_birth_date' => ['required', 'date', 'after_or_equal:'.now()->subYearsNoOverflow(8)->toDateString(), 'before_or_equal:today'],
            'child_gender' => ['required', 'in:Laki,Perempuan'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'remove_avatar' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama orang tua wajib diisi.',
            'phone.required' => 'Nomor WhatsApp / telepon wajib diisi.',
            'phone.min' => 'Nomor WhatsApp / telepon minimal 9 karakter.',
            'phone.regex' => 'Format nomor WhatsApp / telepon tidak valid.',
            'child_name.required' => 'Nama anak wajib diisi.',
            'child_birth_date.required' => 'Tanggal lahir anak wajib diisi.',
            'child_birth_date.after_or_equal' => 'Umur anak maksimal 8 tahun.',
            'child_birth_date.before_or_equal' => 'Tanggal lahir anak tidak boleh melebihi hari ini.',
            'child_gender.required' => 'Jenis kelamin anak wajib dipilih.',
            'child_gender.in' => 'Jenis kelamin anak harus Laki atau Perempuan.',
            'avatar.image' => 'File profil harus berupa gambar.',
            'avatar.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto maksimal 1 MB.',
        ]);

        /** @var User $user */
        $user = $request->user();

        if ($request->hasFile('avatar')) {
            $this->deleteLocalAvatar($user->avatar);
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = '/storage/'.$path;
        } elseif ($request->boolean('remove_avatar')) {
            $this->deleteLocalAvatar($user->avatar);
            $user->avatar = null;
        }

        $user->fill([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'child_name' => $validated['child_name'],
            'child_birth_date' => $validated['child_birth_date'],
            'child_gender' => $validated['child_gender'],
        ]);

        $user->save();

        return redirect()->route('user.profile')
            ->with('success', 'Profil berhasil diperbarui.');
    }

    private function deleteLocalAvatar(?string $avatar): void
    {
        if (is_string($avatar) && Str::startsWith($avatar, '/storage/avatars/')) {
            Storage::disk('public')->delete(Str::after($avatar, '/storage/'));
        }
    }
}

