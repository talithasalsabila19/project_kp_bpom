<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user()->load(['role', 'subKegiatan']);
        return view('profil.index', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,' . $user->id],
            'telepon' => ['nullable', 'string', 'max:30'],
            'jabatan' => ['nullable', 'string', 'max:150'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email dinas wajib diisi.',
            'email.unique' => 'Email dinas sudah digunakan akun lain.',
        ]);

        $lama = $user->only(['name', 'email', 'telepon', 'jabatan']);
        // NIP, kode_pegawai, role_id, dan username tidak boleh diubah bebas oleh pengguna
        $user->update($validated);

        AuditService::log('update_profil', 'users', $user->id, $lama, $validated, 'Pengguna memperbarui data profil.');

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $user->update(['password' => Hash::make($validated['password'])]);

        AuditService::log('ubah_password', 'users', $user->id, null, null, 'Pengguna mengubah kata sandi akun.');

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
