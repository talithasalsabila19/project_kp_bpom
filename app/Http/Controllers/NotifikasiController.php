<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = $request->get('filter', 'semua');

        $query = Notifikasi::where('user_id', $user->id)->latest();
        if ($filter === 'belum_dibaca') {
            $query->where('is_read', false);
        } elseif ($filter === 'sudah_dibaca') {
            $query->where('is_read', true);
        }

        $notifikasi = $query->paginate(12)->withQueryString();
        $unreadCount = Notifikasi::where('user_id', $user->id)->where('is_read', false)->count();

        return view('notifikasi.index', compact('notifikasi', 'filter', 'unreadCount'));
    }

    public function markRead(Request $request, Notifikasi $notifikasi): RedirectResponse
    {
        abort_unless($notifikasi->user_id === $request->user()->id, 403);

        $notifikasi->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        if ($request->boolean('redirect') && $notifikasi->tautan) {
            return redirect($notifikasi->tautan);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        Notifikasi::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return back()->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
    }
}
