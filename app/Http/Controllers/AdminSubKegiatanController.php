<?php

namespace App\Http\Controllers;

use App\Models\MasterKlasifikasiArsip;
use App\Models\SubKegiatan;
use App\Services\AuditService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminSubKegiatanController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
            'kode_utama' => ['nullable', Rule::in(MasterKlasifikasiArsip::ALLOWED_ROOT_CODES)],
        ]);

        $query = SubKegiatan::query()->with(['klasifikasiArsip', 'parent']);

        if (! empty($filters['q'])) {
            $like = '%' . mb_strtolower(trim($filters['q'])) . '%';
            $query->where(function (Builder $q) use ($like): void {
                $q->whereRaw('LOWER(nama) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(kode) LIKE ?', [$like])
                    ->orWhereRaw("LOWER(COALESCE(deskripsi, '')) LIKE ?", [$like])
                    ->orWhereHas('klasifikasiArsip', function (Builder $sub) use ($like): void {
                        $sub->whereRaw('LOWER(kode) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(nama) LIKE ?', [$like]);
                    });
            });
        }

        if (! empty($filters['status'])) {
            $query->where('is_active', $filters['status'] === 'aktif');
        }

        if (! empty($filters['kode_utama'])) {
            $query->whereHas('klasifikasiArsip', fn (Builder $q) => $q->where('kode_utama', $filters['kode_utama']));
        }

        $items = $query->orderBy('kode')->paginate(12)->withQueryString();

        // Hanya kode resmi OT, PM, HM dari Kepka BPOM No. 228 Tahun 2023
        $klasifikasiList = MasterKlasifikasiArsip::query()
            ->whereIn('kode_utama', MasterKlasifikasiArsip::ALLOWED_ROOT_CODES)
            ->where('is_active', true)
            ->orderBy('kode')
            ->get();

        $parentOptions = SubKegiatan::query()->whereNull('parent_id')->orderBy('kode')->get();

        return view('admin.sub-kegiatan.index', compact(
            'items',
            'klasifikasiList',
            'parentOptions',
            'filters',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:200'],
            'klasifikasi_arsip_id' => ['required', 'integer', 'exists:master_klasifikasi_arsip,id'],
            'is_active' => ['required', 'boolean'],
        ], [
            'nama.required' => 'Nama sub kegiatan wajib diisi.',
            'klasifikasi_arsip_id.required' => 'Kode klasifikasi arsip resmi (OT, PM, atau HM) wajib dipilih.',
        ]);

        $arsip = $this->assertAllowedClassification((int) $validated['klasifikasi_arsip_id']);
        $validated['kode'] = $this->resolveKodeFromArsip($arsip);

        $sub = SubKegiatan::query()->create($validated);

        AuditService::log(
            'tambah_sub_kegiatan',
            'sub_kegiatan',
            $sub->id,
            null,
            $sub->only(['kode', 'nama', 'klasifikasi_arsip_id', 'is_active']),
            "Menambahkan sub-kegiatan {$sub->nama} ({$sub->kode})"
        );

        return redirect()->route('admin.sub-kegiatan.index')
            ->with('success', "Sub-kegiatan \"{$sub->nama}\" ({$sub->kode}) berhasil ditambahkan.");
    }

    public function update(Request $request, SubKegiatan $subKegiatan): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:200'],
            'klasifikasi_arsip_id' => ['required', 'integer', 'exists:master_klasifikasi_arsip,id'],
            'is_active' => ['required', 'boolean'],
        ], [
            'nama.required' => 'Nama sub kegiatan wajib diisi.',
            'klasifikasi_arsip_id.required' => 'Kode klasifikasi arsip resmi (OT, PM, atau HM) wajib dipilih.',
        ]);

        $arsip = $this->assertAllowedClassification((int) $validated['klasifikasi_arsip_id']);

        $lama = $subKegiatan->only(['kode', 'nama', 'klasifikasi_arsip_id', 'is_active']);
        if ((int) $subKegiatan->klasifikasi_arsip_id !== (int) $arsip->id || str_starts_with((string) $subKegiatan->kode, 'INF-')) {
            $validated['kode'] = $this->resolveKodeFromArsip($arsip, $subKegiatan->id);
        }

        $subKegiatan->update($validated);

        AuditService::log(
            'edit_sub_kegiatan',
            'sub_kegiatan',
            $subKegiatan->id,
            $lama,
            $subKegiatan->only(['kode', 'nama', 'klasifikasi_arsip_id', 'is_active']),
            "Memperbarui sub-kegiatan {$subKegiatan->nama} ({$subKegiatan->kode})"
        );

        return redirect()->route('admin.sub-kegiatan.index')
            ->with('success', "Sub-kegiatan \"{$subKegiatan->nama}\" ({$subKegiatan->kode}) berhasil diperbarui.");
    }

    public function destroy(SubKegiatan $subKegiatan): RedirectResponse
    {
        $relations = [];
        if ($subKegiatan->rencanaKerja()->exists()) {
            $relations[] = 'Rencana Kerja';
        }
        if ($subKegiatan->dinasLuar()->exists()) {
            $relations[] = 'Perjalanan Dinas';
        }
        if ($subKegiatan->pagu()->exists()) {
            $relations[] = 'Pagu Anggaran';
        }
        if ($subKegiatan->users()->exists()) {
            $relations[] = 'Pegawai PIC';
        }
        if ($subKegiatan->children()->exists()) {
            $relations[] = 'Sub-Kegiatan Turunan';
        }

        if (! empty($relations)) {
            return back()->withErrors([
                'delete' => "Sub-kegiatan \"{$subKegiatan->nama}\" tidak dapat dihapus karena masih digunakan pada: " . implode(', ', $relations) . '. Nonaktifkan statusnya sebagai gantinya.',
            ]);
        }

        $snapshot = $subKegiatan->only(['kode', 'nama']);
        $subKegiatan->delete();

        AuditService::log('hapus_sub_kegiatan', 'sub_kegiatan', null, $snapshot, null, "Menghapus sub-kegiatan {$snapshot['nama']} ({$snapshot['kode']})");

        return redirect()->route('admin.sub-kegiatan.index')
            ->with('success', "Sub-kegiatan \"{$snapshot['nama']}\" berhasil dihapus.");
    }

    private function resolveKodeFromArsip(MasterKlasifikasiArsip $arsip, ?int $ignoreId = null): string
    {
        $base = $arsip->kode;
        $candidate = $base;
        $suffix = 2;

        while (SubKegiatan::query()
            ->where('kode', $candidate)
            ->when($ignoreId !== null, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $candidate = "{$base}-{$suffix}";
            $suffix++;
        }

        return $candidate;
    }

    private function assertAllowedClassification(int $id): MasterKlasifikasiArsip
    {
        $arsip = MasterKlasifikasiArsip::query()->find($id);

        if (! $arsip || ! in_array($arsip->kode_utama, MasterKlasifikasiArsip::ALLOWED_ROOT_CODES, true) || ! $arsip->is_active) {
            throw ValidationException::withMessages([
                'klasifikasi_arsip_id' => 'Kode klasifikasi arsip tidak sah. SIKOM hanya memperbolehkan kode resmi OT, PM, dan HM sesuai Kepka BPOM Nomor 228 Tahun 2023.',
            ]);
        }

        return $arsip;
    }
}
