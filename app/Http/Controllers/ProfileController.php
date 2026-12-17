<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Services\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly LeaveService $leaves,
        private readonly AuditService $audit,
    ) {}

    public function edit(Request $request): View
    {
        $user = $request->user()->load(['division', 'jobPosition']);

        return view('profile.edit', [
            'user' => $user,
            'quotaSummary' => $user->role->canSubmitLeave() ? $this->leaves->quotaSummary($user) : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
        ];

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $payload['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($payload);

        $this->audit->log($user, 'profile.updated', $user, 'Memperbarui profil & foto akun pribadi.');

        return back()->with('success', 'Profil pribadi berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ], [
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal 6 karakter.',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->audit->log($user, 'profile.password_changed', $user, 'Mengubah password akun secara mandiri.');

        return back()->with('success', 'Password berhasil diperbarui.');
    }
}
