<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            $destination = match (true) {
                $user->hasRole('admin_sistem') => 'admin.dashboard',
                $user->hasRole('ketua_tim') => 'ketua.dashboard',
                default => 'dashboard',
            };

            return redirect()->route($destination);
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'identity' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
            'selected_role' => ['required', Rule::in(['admin_sistem', 'staff', 'ketua_tim', 'admin_keuangan'])],
        ], [
            'identity.required' => 'NIP, username, atau email dinas wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
            'selected_role.required' => 'Akses peran terdaftar wajib dipilih.',
            'selected_role.in' => 'Pilihan peran tidak valid.',
        ]);

        $identity = trim($credentials['identity']);
        $selectedRole = $credentials['selected_role'];
        $remember = $request->boolean('remember');

        if ($identity === '' || $credentials['password'] === '') {
            return back()
                ->withInput($request->only('identity', 'selected_role', 'remember'))
                ->withErrors(['identity' => 'NIP/Email dan kata sandi wajib diisi.']);
        }

        $user = User::with('role')
            ->where('email', $identity)
            ->orWhere('nip', $identity)
            ->orWhere('username', $identity)
            ->orWhere('kode_pegawai', strtoupper($identity))
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('identity', 'selected_role', 'remember'))
                ->withErrors(['identity' => 'NIP/Email atau kata sandi tidak sesuai.']);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('identity', 'selected_role'))
                ->withErrors(['identity' => 'Akun Anda sedang tidak aktif. Hubungi Admin Sistem.']);
        }

        $actualRole = $user->role?->name;

        // Pastikan peran yang dipilih pada form login cocok dengan peran asli akun di database
        if ($actualRole !== $selectedRole) {
            return back()
                ->withInput($request->only('identity', 'selected_role', 'remember'))
                ->withErrors([
                    'selected_role' => 'Peran yang dipilih tidak sesuai dengan hak akses akun Anda. Silakan pilih peran yang sesuai.',
                ]);
        }

        if (! in_array($actualRole, ['staff', 'admin_sistem', 'ketua_tim'], true)) {
            return back()
                ->withInput($request->only('identity', 'selected_role'))
                ->withErrors([
                    'identity' => 'Pada tahap ini modul Staff, Ketua Tim, dan Admin Sistem yang aktif. Dashboard '.($user->role?->display_name ?? 'role tersebut').' disiapkan untuk pengembangan tahap berikutnya.',
                ]);
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $destination = match ($actualRole) {
            'admin_sistem' => 'admin.dashboard',
            'ketua_tim' => 'ketua.dashboard',
            default => 'dashboard',
        };

        return redirect()->intended(route($destination))
            ->with('success', 'Selamat datang kembali, '.$user->name.'.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari SIKOM.');
    }
}
