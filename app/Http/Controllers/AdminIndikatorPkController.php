<?php

namespace App\Http\Controllers;

use App\Models\IndikatorPk;
use App\Models\SubKegiatan;
use App\Services\AuditService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminIndikatorPkController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'tahun' => ['nullable', 'integer', 'min:2020', 'max:2100'],
        ]);

        $query = IndikatorPk::query()->with('subKegiatan');

        if (! empty($filters['q'])) {
            $like = '%' . mb_strtolower(trim($filters['q'])) . '%';
            $query->where(function (Builder $q) use ($like): void {
                $q->whereRaw('LOWER(nama) LIKE ?', [$like])
                    ->orWhereRaw("LOWER(COALESCE(target_deskripsi, '')) LIKE ?", [$like])
                    ->orWhereRaw('LOWER(kode) LIKE ?', [$like]);
            });
        }

        if (! empty($filters['tahun'])) {
            $query->where('tahun', (int) $filters['tahun']);
        }

        $items = $query->orderByDesc('tahun')->orderBy('kode')->paginate(12)->withQueryString();
        $tahunOptions = IndikatorPk::query()->select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun');
        if ($tahunOptions->isEmpty()) {
            $tahunOptions = collect([now()->year, now()->year + 1]);
        }
        $subKegiatanList = SubKegiatan::query()->where('is_active', true)->orderBy('kode')->get();

        return view('admin.indikator-pk.index', compact(
            'items',
            'tahunOptions',
            'subKegiatanList',
            'filters',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'target_deskripsi' => ['nullable', 'string', 'max:2000'],
            'target_nilai' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'satuan' => ['required', 'string', 'max:50'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'sub_kegiatan_id' => ['nullable', 'integer', 'exists:sub_kegiatan,id'],
        ], [
            'nama.required' => 'Nama indikator wajib diisi.',
            'target_nilai.required' => 'Target indikator wajib diisi.',
            'satuan.required' => 'Satuan indikator wajib diisi.',
        ]);

        $seq = IndikatorPk::query()->where('tahun', $validated['tahun'])->count() + 1;
        do {
            $kode = sprintf('PK-%d.%02d', $validated['tahun'], $seq);
            $seq++;
        } while (IndikatorPk::query()->where('kode', $kode)->exists());

        $validated['kode'] = $kode;
        $validated['is_active'] = true;

        $pk = IndikatorPk::query()->create($validated);

        AuditService::log(
            'tambah_indikator_pk',
            'indikator_pk',
            $pk->id,
            null,
            $pk->only(['kode', 'nama', 'target_nilai', 'satuan', 'tahun']),
            "Menetapkan indikator PK: {$pk->nama} ({$pk->target_display} {$pk->satuan})"
        );

        return redirect()->route('admin.indikator-pk.index')
            ->with('success', "Indikator PK \"{$pk->nama}\" berhasil ditambahkan.");
    }

    public function update(Request $request, IndikatorPk $indikatorPk): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'target_deskripsi' => ['nullable', 'string', 'max:2000'],
            'target_nilai' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'satuan' => ['required', 'string', 'max:50'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'sub_kegiatan_id' => ['nullable', 'integer', 'exists:sub_kegiatan,id'],
        ]);

        $lama = $indikatorPk->only(['nama', 'target_deskripsi', 'target_nilai', 'satuan', 'tahun']);
        $indikatorPk->update($validated);

        AuditService::log(
            'edit_indikator_pk',
            'indikator_pk',
            $indikatorPk->id,
            $lama,
            $indikatorPk->only(['nama', 'target_deskripsi', 'target_nilai', 'satuan', 'tahun']),
            "Memperbarui indikator PK: {$indikatorPk->nama}"
        );

        return redirect()->route('admin.indikator-pk.index')
            ->with('success', "Indikator PK \"{$indikatorPk->nama}\" berhasil diperbarui.");
    }

    public function destroy(IndikatorPk $indikatorPk): RedirectResponse
    {
        $snapshot = $indikatorPk->only(['kode', 'nama', 'tahun']);
        $indikatorPk->delete();

        AuditService::log(
            'hapus_indikator_pk',
            'indikator_pk',
            null,
            $snapshot,
            null,
            "Menghapus indikator PK: {$snapshot['nama']}"
        );

        return redirect()->route('admin.indikator-pk.index')
            ->with('success', "Indikator PK \"{$snapshot['nama']}\" berhasil dihapus.");
    }
}
