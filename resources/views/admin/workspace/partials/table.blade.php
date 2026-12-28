<section class="sim-card overflow-hidden">
    <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3 sm:px-5">
        <div>
            <h2 class="text-sm font-semibold text-slate-800">
                {{ $section === 'reports' ? 'Daftar Rencana Kerja' : $title }}
            </h2>
            <p class="mt-0.5 text-xs text-slate-500">
                {{ $items->total() }} data
                @if(in_array($section, ['budgets', 'activities', 'trips', 'spj'], true))
                    · Tahun {{ $year }}
                @endif
            </p>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[720px] text-left">
            @if(in_array($section, ['users', 'employees'], true))
                <thead><tr>
                    <th class="px-4 py-3 sm:px-5">Pegawai</th>
                    @if($section === 'users')<th class="px-4 py-3">Role</th>@endif
                    <th class="px-4 py-3">Subkegiatan</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr></thead>
            @elseif($section === 'master-data')
                <thead><tr><th class="px-4 py-3 sm:px-5">Kode</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Keterangan</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
            @elseif($section === 'budgets')
                <thead><tr><th class="px-4 py-3 sm:px-5">Subkegiatan</th><th class="px-4 py-3 text-right">Pagu awal</th><th class="px-4 py-3 text-right">Dana terikat</th><th class="px-4 py-3 text-right">Realisasi</th><th class="px-4 py-3 text-right">Sisa pagu</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
            @elseif($section === 'activities' || $section === 'reports')
                <thead><tr><th class="px-4 py-3 sm:px-5">Kegiatan</th><th class="px-4 py-3">Pegawai</th><th class="px-4 py-3">Subkegiatan</th><th class="px-4 py-3">Periode</th><th class="px-4 py-3 text-right">Anggaran</th><th class="px-4 py-3">Progres</th></tr></thead>
            @elseif($section === 'trips')
                <thead><tr><th class="px-4 py-3 sm:px-5">Penugasan</th><th class="px-4 py-3">Pegawai</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Tujuan</th><th class="px-4 py-3 text-right">Estimasi biaya</th><th class="px-4 py-3">Status</th></tr></thead>
            @else
                <thead><tr><th class="px-4 py-3 sm:px-5">Nomor SPJ</th><th class="px-4 py-3">Pegawai / kegiatan</th><th class="px-4 py-3">Tenggat</th><th class="px-4 py-3">Kelengkapan</th><th class="px-4 py-3 text-right">Realisasi</th><th class="px-4 py-3">Status</th></tr></thead>
            @endif

            <tbody class="divide-y divide-slate-100">
            @forelse($items as $item)
                @if(in_array($section, ['users', 'employees'], true))
                    <tr x-data>
                        <td class="px-4 py-3 sm:px-5">
                            <p class="font-medium text-slate-800">{{ $item->name }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $item->nip }} · {{ $item->email }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $item->jabatan ?: 'Jabatan belum diisi' }}</p>
                        </td>
                        @if($section === 'users')
                            <td class="px-4 py-3"><span class="rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-600">{{ $item->role?->display_name ?? 'Belum ditentukan' }}</span></td>
                        @endif
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $item->subKegiatan?->nama ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full border px-2 py-1 text-[11px] font-medium {{ $item->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-slate-100 text-slate-600' }}">
                                {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" class="sim-button-secondary min-h-8 px-2.5 py-1.5" @click="$refs.editor.showModal()">Edit</button>
                                <form method="POST" action="{{ route('admin.records.status', ['section' => 'users', 'record' => $item->id]) }}" onsubmit="return confirm('{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ addslashes($item->name) }}?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" @disabled($item->id === auth()->id()) class="sim-button-secondary min-h-8 px-2.5 py-1.5 disabled:cursor-not-allowed disabled:opacity-50">
                                        {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                            <dialog x-ref="editor" class="admin-dialog text-left">
                                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                                    <div><h2 class="font-semibold text-slate-900">Edit {{ $section === 'employees' ? 'data pegawai' : 'pengguna' }}</h2><p class="mt-1 text-xs text-slate-500">{{ $item->name }}</p></div>
                                    <button type="button" @click="$refs.editor.close()" class="rounded-md p-2 text-slate-500 hover:bg-slate-100" aria-label="Tutup"><i data-lucide="x" class="h-4 w-4"></i></button>
                                </div>
                                <form method="POST" action="{{ route('admin.records.update', ['section' => $section, 'record' => $item->id]) }}" class="space-y-4 p-5">
                                    @csrf
                                    @method('PUT')
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <label class="admin-form-field sm:col-span-2"><span>Nama lengkap</span><input name="name" value="{{ $item->name }}" required maxlength="150"></label>
                                        <label class="admin-form-field"><span>NIP</span><input name="nip" value="{{ $item->nip }}" required maxlength="30"></label>
                                        <label class="admin-form-field"><span>Kode pegawai</span><input name="kode_pegawai" value="{{ $item->kode_pegawai }}" maxlength="30"></label>
                                        <label class="admin-form-field"><span>Username</span><input name="username" value="{{ $item->username }}" maxlength="80"></label>
                                        <label class="admin-form-field"><span>Email dinas</span><input type="email" name="email" value="{{ $item->email }}" required maxlength="150"></label>
                                        <label class="admin-form-field"><span>Jabatan</span><input name="jabatan" value="{{ $item->jabatan }}" maxlength="150"></label>
                                        <label class="admin-form-field"><span>Unit kerja</span><input name="unit_kerja" value="{{ $item->unit_kerja }}" required maxlength="150"></label>
                                        <label class="admin-form-field"><span>Nomor telepon</span><input name="telepon" value="{{ $item->telepon }}" maxlength="30"></label>
                                        <label class="admin-form-field"><span>Subkegiatan</span><select name="sub_kegiatan_id"><option value="">Tidak terikat</option>@foreach($subKegiatanOptions as $subOption)<option value="{{ $subOption->id }}" @selected($item->sub_kegiatan_id === $subOption->id)>{{ $subOption->kode }} — {{ $subOption->nama }}</option>@endforeach</select></label>
                                        @if($section === 'users')
                                            <label class="admin-form-field"><span>Role</span><select name="role_id" required>@foreach($roles as $role)<option value="{{ $role->id }}" @selected($item->role_id === $role->id)>{{ $role->display_name }}</option>@endforeach</select></label>
                                        @endif
                                    </div>
                                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                                        <button type="button" class="sim-button-secondary" @click="$refs.editor.close()">Batal</button>
                                        <button type="submit" class="sim-button-primary"><i data-lucide="save" class="h-4 w-4"></i>Simpan perubahan</button>
                                    </div>
                                </form>
                                @if($section === 'users')
                                    <form method="POST" action="{{ route('admin.users.reset-password', $item) }}" class="space-y-3 border-t border-slate-100 bg-slate-50 p-5">
                                        @csrf
                                        <div><h3 class="text-sm font-semibold text-slate-800">Reset kata sandi</h3><p class="mt-1 text-xs text-slate-500">Kata sandi baru akan berlaku setelah disimpan.</p></div>
                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                            <label class="admin-form-field"><span>Kata sandi baru</span><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
                                            <label class="admin-form-field"><span>Konfirmasi kata sandi</span><input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
                                        </div>
                                        <div class="flex justify-end"><button type="submit" class="sim-button-secondary">Reset kata sandi</button></div>
                                    </form>
                                @endif
                            </dialog>
                        </td>
                    </tr>
                @elseif($section === 'master-data')
                    <tr x-data>
                        <td class="px-4 py-3 sm:px-5"><span class="rounded bg-slate-100 px-2 py-1 font-mono text-xs text-slate-700">{{ $item->kode }}</span></td>
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $item->nama }}</td>
                        <td class="max-w-sm px-4 py-3 text-xs text-slate-600">{{ \Illuminate\Support\Str::limit($item->deskripsi ?? $item->keterangan ?? '—', 90) }}</td>
                        <td class="px-4 py-3"><span class="rounded-full border px-2 py-1 text-[11px] font-medium {{ $item->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-slate-100 text-slate-600' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" class="sim-button-secondary min-h-8 px-2.5 py-1.5" @click="$refs.editor.showModal()">Edit</button>
                                <form method="POST" action="{{ route('admin.records.status', ['section' => 'master-data', 'record' => $item->id, 'jenis' => $selectedType]) }}" onsubmit="return confirm('{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }} data {{ addslashes($item->nama) }}?')">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="sim-button-secondary min-h-8 px-2.5 py-1.5">{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                            </div>
                            <dialog x-ref="editor" class="admin-dialog text-left">
                                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                                    <div><h2 class="font-semibold text-slate-900">Edit data master</h2><p class="mt-1 text-xs text-slate-500">{{ $masterTypes[$selectedType] }}</p></div>
                                    <button type="button" @click="$refs.editor.close()" class="rounded-md p-2 text-slate-500 hover:bg-slate-100" aria-label="Tutup"><i data-lucide="x" class="h-4 w-4"></i></button>
                                </div>
                                <form method="POST" action="{{ route('admin.records.update', ['section' => 'master-data', 'record' => $item->id]) }}" class="space-y-4 p-5">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="jenis" value="{{ $selectedType }}">
                                    <label class="admin-form-field"><span>Kode</span><input name="kode" value="{{ $item->kode }}" required maxlength="50"></label>
                                    <label class="admin-form-field"><span>Nama</span><input name="nama" value="{{ $item->nama }}" required maxlength="200"></label>
                                    <label class="admin-form-field"><span>{{ $selectedType === 'sub_kegiatan' ? 'Deskripsi' : 'Keterangan' }}</span><textarea name="keterangan" maxlength="5000">{{ $item->deskripsi ?? $item->keterangan }}</textarea></label>
                                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                                        <button type="button" class="sim-button-secondary" @click="$refs.editor.close()">Batal</button>
                                        <button type="submit" class="sim-button-primary">Simpan perubahan</button>
                                    </div>
                                </form>
                            </dialog>
                        </td>
                    </tr>
                @elseif($section === 'budgets')
                    <tr x-data>
                        <td class="px-4 py-3 sm:px-5"><p class="font-medium text-slate-800">{{ $item->subKegiatan?->nama }}</p><p class="mt-0.5 text-xs text-slate-500">{{ $item->subKegiatan?->kode }} · TA {{ $item->tahun }}</p></td>
                        <td class="px-4 py-3 text-right tabular-nums text-slate-700">Rp {{ number_format($item->pagu_awal, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-slate-600">Rp {{ number_format($item->dana_terikat, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-slate-600">Rp {{ number_format($item->realisasi, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right tabular-nums font-semibold {{ $item->sisa_pagu_raw < 0 ? 'text-red-700' : 'text-slate-800' }}">Rp {{ number_format($item->sisa_pagu_raw, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right"><button type="button" class="sim-button-secondary min-h-8 px-2.5 py-1.5" @click="$refs.editor.showModal()">Edit pagu</button>
                            <dialog x-ref="editor" class="admin-dialog text-left">
                                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                                    <div><h2 class="font-semibold text-slate-900">Edit pagu anggaran</h2><p class="mt-1 text-xs text-slate-500">{{ $item->subKegiatan?->nama }} · TA {{ $item->tahun }}</p></div>
                                    <button type="button" @click="$refs.editor.close()" class="rounded-md p-2 text-slate-500 hover:bg-slate-100" aria-label="Tutup"><i data-lucide="x" class="h-4 w-4"></i></button>
                                </div>
                                <form method="POST" action="{{ route('admin.records.update', ['section' => 'budgets', 'record' => $item->id]) }}" class="space-y-4 p-5">
                                    @csrf @method('PUT')
                                    <label class="admin-form-field"><span>Subkegiatan</span><select name="sub_kegiatan_id" required>@foreach($subKegiatanOptions as $subOption)<option value="{{ $subOption->id }}" @selected($item->sub_kegiatan_id === $subOption->id)>{{ $subOption->kode }} — {{ $subOption->nama }}</option>@endforeach</select></label>
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <label class="admin-form-field"><span>Tahun anggaran</span><input type="number" name="tahun" value="{{ $item->tahun }}" min="2000" max="2100" required></label>
                                        <label class="admin-form-field"><span>Pagu awal (Rp)</span><input type="number" name="pagu_awal" value="{{ $item->pagu_awal }}" min="0" step="0.01" required></label>
                                    </div>
                                    <p class="rounded-md bg-slate-50 p-3 text-xs text-slate-600">Dana terikat: Rp {{ number_format($item->dana_terikat, 0, ',', '.') }} · Realisasi: Rp {{ number_format($item->realisasi, 0, ',', '.') }}. Pagu tidak dapat ditetapkan di bawah total tersebut.</p>
                                    <label class="admin-form-field"><span>Keterangan</span><textarea name="keterangan" maxlength="5000">{{ $item->keterangan }}</textarea></label>
                                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                                        <button type="button" class="sim-button-secondary" @click="$refs.editor.close()">Batal</button>
                                        <button type="submit" class="sim-button-primary">Simpan perubahan</button>
                                    </div>
                                </form>
                            </dialog>
                        </td>
                    </tr>
                @elseif($section === 'activities' || $section === 'reports')
                    <tr>
                        <td class="max-w-xs px-4 py-3 sm:px-5"><p class="font-medium text-slate-800">{{ $item->nama_kegiatan }}</p><p class="mt-0.5 text-xs text-slate-500">{{ $item->tanggal_mulai?->format('d M Y') }} – {{ $item->tanggal_selesai?->format('d M Y') }}</p></td>
                        <td class="px-4 py-3 text-slate-600">{{ $item->user?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $item->subKegiatan?->kode }} · {{ $item->subKegiatan?->nama }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $item->label_periode }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-slate-700">Rp {{ number_format($item->estimasi_anggaran, 0, ',', '.') }}</td>
                        <td class="px-4 py-3"><span class="rounded-full border px-2 py-1 text-[11px] font-medium {{ $item->badge_status_classes }}">{{ $item->label_status }}</span></td>
                    </tr>
                @elseif($section === 'trips')
                    <tr>
                        <td class="max-w-xs px-4 py-3 sm:px-5"><p class="font-medium text-slate-800">{{ $item->nama_kegiatan }}</p><p class="mt-0.5 text-xs text-slate-500">{{ $item->nomor_surat_tugas ?: 'Nomor surat belum tersedia' }}</p></td>
                        <td class="px-4 py-3 text-slate-600">{{ $item->pic?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $item->tanggal_berangkat?->format('d/m/Y') }} – {{ $item->tanggal_pulang?->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $item->tujuan }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-slate-700">Rp {{ number_format($item->estimasi_biaya, 0, ',', '.') }}</td>
                        <td class="px-4 py-3"><span class="rounded-full border px-2 py-1 text-[11px] font-medium {{ $item->badge_status_classes }}">{{ $item->label_status }}</span></td>
                    </tr>
                @else
                    <tr>
                        <td class="px-4 py-3 sm:px-5"><p class="font-mono text-xs font-semibold text-[#004282]">{{ $item->kode_spj }}</p><p class="mt-0.5 text-xs text-slate-500">Dibuat {{ $item->tanggal_dibuat?->format('d/m/Y') }}</p></td>
                        <td class="px-4 py-3"><p class="font-medium text-slate-800">{{ $item->pic?->name ?? '—' }}</p><p class="mt-0.5 text-xs text-slate-500">{{ $item->dinasLuar?->nama_kegiatan }}</p></td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $item->tenggat_spj?->format('d/m/Y') }}</td>
                        <td class="px-4 py-3"><span class="text-xs text-slate-600">{{ $item->checklist_completed_count }}/6 dokumen</span><div class="mt-1 h-1.5 w-24 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-[#08A956]" style="width: {{ $item->checklist_percent }}%"></div></div></td>
                        <td class="px-4 py-3 text-right tabular-nums text-slate-700">Rp {{ number_format($item->realisasi_final ?? $item->total_pengeluaran_riil, 0, ',', '.') }}</td>
                        <td class="px-4 py-3"><span class="rounded-full border px-2 py-1 text-[11px] font-medium {{ $item->badge_status_classes }}">{{ $item->label_status }}</span></td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="8" class="px-5 py-14 text-center">
                        <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-500"><i data-lucide="inbox" class="h-5 w-5"></i></span>
                        <p class="mt-3 text-sm font-medium text-slate-700">Belum ada data</p>
                        <p class="mt-1 text-xs text-slate-500">Data akan muncul setelah tercatat di sistem atau setelah filter disesuaikan.</p>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($items->hasPages())
        <div class="border-t border-slate-100 px-4 py-3 sm:px-5">{{ $items->links() }}</div>
    @endif
</section>
