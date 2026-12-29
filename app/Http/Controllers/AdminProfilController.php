<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AdminProfilController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user()->load('role');

        return view('admin.profil.index', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'nip' => ['required', 'string', 'max:30', Rule::unique('users', 'nip')->ignore($user->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'unit_kerja' => ['required', 'string', 'max:150'],
            'telepon' => ['nullable', 'string', 'max:30'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email dinas wajib diisi.',
            'email.unique' => 'Email dinas sudah digunakan oleh akun lain.',
            'nip.unique' => 'NIP sudah terdaftar pada akun lain.',
        ]);

        // Pastikan Admin tidak bisa memanipulasi role atau status aktif melalui request profil
        $lama = $user->only(['name', 'nip', 'email', 'jabatan', 'unit_kerja', 'telepon']);
        $user->update($validated);

        AuditService::log(
            'ubah_profil_admin',
            'users',
            $user->id,
            $lama,
            $user->only(['name', 'nip', 'email', 'jabatan', 'unit_kerja', 'telepon']),
            'Admin Sistem memperbarui informasi akun sendiri.'
        );

        return redirect()->route('admin.profil.index')
            ->with('success', 'Informasi akun Admin Sistem berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $user->update(['password' => Hash::make($validated['password'])]);

        AuditService::log(
            'ubah_password_admin',
            'users',
            $user->id,
            null,
            null,
            'Admin Sistem mengubah kata sandi akun sendiri.'
        );

        return redirect()->route('admin.profil.index')
            ->with('success', 'Kata sandi Admin Sistem berhasil diperbarui.');
    }
}
