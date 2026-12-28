<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            $destination = Auth::user()->hasRole('admin_sistem') ? 'admin.dashboard' : 'dashboard';

            return redirect()->route($destination);
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'identity' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'identity.required' => 'NIP, username, atau email dinas wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $identity = trim($credentials['identity']);
        $remember = $request->boolean('remember');

        $user = User::with('role')
            ->where('email', $identity)
            ->orWhere('nip', $identity)
            ->orWhere('username', $identity)
            ->orWhere('kode_pegawai', strtoupper($identity))
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('identity', 'remember'))
                ->withErrors(['identity' => 'NIP/Email atau kata sandi tidak sesuai.']);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('identity'))
                ->withErrors(['identity' => 'Akun Anda sedang tidak aktif.']);
        }

        if (! in_array($user->role?->name, ['staff', 'admin_sistem'], true)) {
            return back()
                ->withInput($request->only('identity'))
                ->withErrors([
                    'identity' => 'Pada tahap ini hanya modul Staf/PIC Sub-Kegiatan dan Admin Sistem yang aktif. Dashboard '.($user->role?->display_name ?? 'role tersebut').' disiapkan untuk pengembangan tahap berikutnya.',
                ]);
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $destination = $user->hasRole('admin_sistem') ? 'admin.dashboard' : 'dashboard';

        return redirect()->intended(route($destination))
            ->with('success', 'Selamat datang kembali, '.$user->name.'.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari SIM-KENDALI INFOKOM.');
    }
}
