<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user()->load('role');

        return view('ketua.profil.index', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,' . $user->id],
            'telepon' => ['nullable', 'string', 'max:30'],
            'unit_kerja' => ['nullable', 'string', 'max:150'],
        ]);

        $lama = $user->only(['name', 'email', 'telepon', 'unit_kerja']);
        $user->update($validated);

        AuditService::log('update_profil_ketua', 'users', $user->id, $lama, $validated, 'Ketua Tim memperbarui profil akun.');

        return back()->with('success', 'Informasi profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user->update(['password' => Hash::make($validated['password'])]);

        AuditService::log('ubah_password_ketua', 'users', $user->id, null, null, 'Ketua Tim mengubah kata sandi akun.');

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $user = $request->user();
        $prefs = [
            'jadwal_dinas' => $request->boolean('jadwal_dinas'),
            'pengingat_spj' => $request->boolean('pengingat_spj'),
            'status_verifikasi' => $request->boolean('status_verifikasi'),
        ];

        $user->update(['preferensi_notifikasi' => $prefs]);

        return back()->with('success', 'Preferensi notifikasi berhasil disimpan.');
    }
}
