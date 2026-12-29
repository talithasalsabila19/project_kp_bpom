<?php

namespace App\Http\Controllers;

use App\Models\MakRevisiLog;
use App\Models\MakStruktur;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminMakController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'level' => ['nullable', Rule::in(array_keys(MakStruktur::LEVELS))],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
            'tahun' => ['nullable', 'integer', 'min:2020', 'max:2100'],
        ]);

        $availableYears = MakStruktur::query()
            ->select('tahun_anggaran')
            ->distinct()
            ->orderByDesc('tahun_anggaran')
            ->pluck('tahun_anggaran');

        $tahun = (int) ($filters['tahun'] ?? $availableYears->first() ?? 2026);

        $allNodes = MakStruktur::query()
            ->where('tahun_anggaran', $tahun)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $totalBaris = $allNodes->count();
        $totalAkunMak = $allNodes->where('level', 'akun')->pluck('kode')->unique()->count();

        $hasFilter = ! empty($filters['q']) || ! empty($filters['level']) || ! empty($filters['status']);

        // Flatten tree in strict parent-child order so Alpine can expand/collapse by parent_id
        $ordered = $this->flattenTree($allNodes);

        if ($hasFilter) {
            $q = ! empty($filters['q']) ? mb_strtolower(trim($filters['q'])) : '';
            $matchedIds = [];
            foreach ($ordered as $node) {
                $matchQ = $q === ''
                    || str_contains(mb_strtolower($node->kode), $q)
                    || str_contains(mb_strtolower($node->uraian), $q)
                    || str_contains(mb_strtolower($node->kode_gabungan), $q);
                $matchLevel = empty($filters['level']) || $node->level === $filters['level'];
                $matchStatus = empty($filters['status'])
                    || ($filters['status'] === 'aktif' ? $node->is_active : ! $node->is_active);
                if ($matchQ && $matchLevel && $matchStatus) {
                    $matchedIds[$node->id] = true;
                }
            }
            $rows = array_values(array_filter($ordered, fn (MakStruktur $n) => isset($matchedIds[$n->id])));
        } else {
            $rows = $ordered;
        }

        $hasChildrenMap = $allNodes->groupBy('parent_id')->keys()->filter()->flip()->all();
        $parentPathMap = [];
        $nodeById = $allNodes->keyBy('id');
        foreach ($allNodes as $n) {
            $ancestors = [];
            $cursor = $n->parent_id;
            while ($cursor && isset($nodeById[$cursor])) {
                $ancestors[] = $cursor;
                $cursor = $nodeById[$cursor]->parent_id;
            }
            $parentPathMap[$n->id] = $ancestors;
        }

        $revisiLogs = MakRevisiLog::query()
            ->with(['mak:id,kode,uraian', 'user:id,name'])
            ->latest('created_at')
            ->limit(15)
            ->get();

        return view('admin.mak.index', compact(
            'rows',
            'allNodes',
            'hasChildrenMap',
            'parentPathMap',
            'tahun',
            'availableYears',
            'totalBaris',
            'totalAkunMak',
            'filters',
            'hasFilter',
            'revisiLogs',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:mak_struktur,id'],
            'tahun_anggaran' => ['required', 'integer', 'min:2020', 'max:2100'],
            'level' => ['nullable', Rule::in(array_keys(MakStruktur::LEVELS))],
            'kode' => ['required', 'string', 'max:60'],
            'uraian' => ['required', 'string', 'max:1000'],
            'pagu_awal' => ['nullable', 'numeric', 'min:0'],
            'pagu_revisi' => ['required', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ], [
            'kode.required' => 'Kode & Struktur wajib diisi.',
            'uraian.required' => 'Uraian wajib diisi.',
            'pagu_revisi.numeric' => 'Pagu revisi harus berupa angka.',
        ]);

        $parent = ! empty($validated['parent_id'])
            ? MakStruktur::query()->findOrFail($validated['parent_id'])
            : null;

        // Tentukan level otomatis berdasarkan kode / parent jika tidak ditentukan
        $level = ! empty($validated['level']) ? $validated['level'] : $this->inferLevel($validated['kode'], $parent);
        $kode = trim($validated['kode']);
        $kodeGabungan = $parent ? "{$parent->kode_gabungan}.{$kode}" : $kode;

        if (MakStruktur::query()
            ->where('tahun_anggaran', $validated['tahun_anggaran'])
            ->where('kode_gabungan', $kodeGabungan)
            ->exists()) {
            throw ValidationException::withMessages([
                'kode' => "Kode {$kode} sudah ada di bawah struktur induk yang sama pada TA {$validated['tahun_anggaran']}.",
            ]);
        }

        $node = DB::transaction(function () use ($validated, $parent, $level, $kode, $kodeGabungan): MakStruktur {
            $urutan = $parent
                ? ((int) MakStruktur::query()->where('parent_id', $parent->id)->max('urutan') ?: $parent->urutan) + 1
                : ((int) MakStruktur::query()->where('tahun_anggaran', $validated['tahun_anggaran'])->max('urutan')) + 1;

            $created = MakStruktur::query()->create([
                'parent_id' => $parent?->id,
                'tahun_anggaran' => $validated['tahun_anggaran'],
                'level' => $level,
                'kode' => $kode,
                'kode_gabungan' => $kodeGabungan,
                'uraian' => trim($validated['uraian']),
                'pagu_awal' => $validated['pagu_awal'] ?? null,
                'pagu_revisi' => $validated['pagu_revisi'],
                'lock_pagu' => 0,
                'realisasi_lalu' => 0,
                'realisasi_ini' => 0,
                'realisasi_sd' => 0,
                'sisa_anggaran' => $validated['pagu_revisi'],
                'urutan' => $urutan,
                'is_active' => $validated['is_active'],
                'sumber_data' => 'Input Admin Sistem',
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            if ((float) $created->pagu_revisi > 0) {
                MakRevisiLog::query()->create([
                    'mak_struktur_id' => $created->id,
                    'pagu_lama' => 0,
                    'pagu_baru' => $created->pagu_revisi,
                    'alasan' => 'Penambahan struktur/akun MAK baru',
                    'changed_by' => auth()->id(),
                    'created_at' => now(),
                ]);
            }

            AuditService::log(
                'tambah_mak',
                'mak_struktur',
                $created->id,
                null,
                $created->only(['kode', 'level', 'uraian', 'pagu_revisi', 'is_active']),
                "Menambahkan baris MAK {$created->kode} — {$created->uraian}"
            );

            return $created;
        });

        return redirect()->route('admin.mak.index', ['tahun' => $node->tahun_anggaran])
            ->with('success', "Kode & struktur \"{$node->kode}\" berhasil ditambahkan.");
    }

    public function update(Request $request, MakStruktur $mak): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:60'],
            'uraian' => ['required', 'string', 'max:1000'],
            'pagu_awal' => ['nullable', 'numeric', 'min:0'],
            'pagu_revisi' => ['required', 'numeric', 'min:0'],
            'alasan_revisi' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'boolean'],
        ]);

        $newKode = trim($validated['kode']);
        $parent = $mak->parent;
        $newKodeGabungan = $parent ? "{$parent->kode_gabungan}.{$newKode}" : $newKode;

        if (MakStruktur::query()
            ->where('tahun_anggaran', $mak->tahun_anggaran)
            ->where('kode_gabungan', $newKodeGabungan)
            ->where('id', '!=', $mak->id)
            ->exists()) {
            throw ValidationException::withMessages([
                'kode' => "Kode {$newKode} sudah ada pada struktur induk yang sama.",
            ]);
        }

        DB::transaction(function () use ($mak, $validated, $newKode, $newKodeGabungan): void {
            $oldPagu = (float) $mak->pagu_revisi;
            $newPagu = (float) $validated['pagu_revisi'];
            $lama = $mak->only(['kode', 'uraian', 'pagu_awal', 'pagu_revisi', 'is_active']);

            $mak->update([
                'kode' => $newKode,
                'kode_gabungan' => $newKodeGabungan,
                'uraian' => trim($validated['uraian']),
                'pagu_awal' => $validated['pagu_awal'] ?? $mak->pagu_awal,
                'pagu_revisi' => $newPagu,
                'sisa_anggaran' => $newPagu - (float) $mak->realisasi_sd,
                'is_active' => $validated['is_active'],
                'updated_by' => auth()->id(),
            ]);

            if (abs($newPagu - $oldPagu) >= 0.01) {
                MakRevisiLog::query()->create([
                    'mak_struktur_id' => $mak->id,
                    'pagu_lama' => $oldPagu,
                    'pagu_baru' => $newPagu,
                    'alasan' => $validated['alasan_revisi'] ?? 'Pembaruan pagu revisi melalui Admin Sistem',
                    'changed_by' => auth()->id(),
                    'created_at' => now(),
                ]);
            }

            AuditService::log(
                'edit_mak',
                'mak_struktur',
                $mak->id,
                $lama,
                $mak->only(['kode', 'uraian', 'pagu_awal', 'pagu_revisi', 'is_active']),
                "Memperbarui MAK {$mak->kode} — {$mak->uraian}"
            );
        });

        return redirect()->route('admin.mak.index', ['tahun' => $mak->tahun_anggaran])
            ->with('success', "Kode & struktur \"{$mak->kode}\" berhasil diperbarui.");
    }

    public function destroy(MakStruktur $mak): RedirectResponse
    {
        $tahun = $mak->tahun_anggaran;
        $childCount = $mak->children()->count();
        $snapshot = $mak->only(['kode', 'uraian', 'level', 'pagu_revisi']);

        DB::transaction(function () use ($mak, $snapshot, $childCount): void {
            $mak->delete();
            AuditService::log(
                'hapus_mak',
                'mak_struktur',
                null,
                $snapshot + ['sub_data_count' => $childCount],
                null,
                "Menghapus MAK {$snapshot['kode']} ({$snapshot['uraian']})" . ($childCount > 0 ? " beserta sub-datanya" : '')
            );
        });

        return redirect()->route('admin.mak.index', ['tahun' => $tahun])
            ->with('success', "Akun/struktur \"{$snapshot['kode']}\" berhasil dihapus.");
    }

    /**
     * @param  \Illuminate\Support\Collection<int, MakStruktur>  $nodes
     * @return array<int, MakStruktur>
     */
    private function flattenTree($nodes): array
    {
        $grouped = $nodes->groupBy(fn (MakStruktur $n) => $n->parent_id ?? 0);
        $result = [];

        $walk = function (int $parentId) use (&$walk, $grouped, &$result): void {
            foreach ($grouped->get($parentId, collect()) as $node) {
                $result[] = $node;
                $walk($node->id);
            }
        };

        $walk(0);

        return $result;
    }

    private function inferLevel(string $kode, ?MakStruktur $parent): string
    {
        $clean = trim($kode);
        if (preg_match('/^5\d{5}$/', $clean)) {
            return 'akun';
        }
        if (preg_match('/^\d{6}$/', $clean)) {
            return 'item';
        }
        if (! $parent) {
            return 'program';
        }

        return match ($parent->level) {
            'program' => 'kegiatan',
            'kegiatan' => 'output_ro',
            'output_ro' => 'komponen',
            'komponen' => 'subkomponen',
            'subkomponen' => 'akun',
            default => 'item',
        };
    }
}
