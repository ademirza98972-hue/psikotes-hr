@extends('layouts.admin', ['judulHalaman' => 'Departemen'])

@section('content')
@php
    $angka = fn ($n) => number_format((int) $n, 0, ',', '.');
    // Form yang dibuka saat halaman dimuat: isian lama (validasi gagal)
    $formAwal = old('_form') ? ['mode' => old('_form'), 'data' => ['id' => (string) old('id', ''), 'nama' => old('nama_departemen', '')]] : null;
@endphp

<div class="mx-auto max-w-7xl space-y-6"
     x-data="kelolaDepartemen({ urlDasar: @js(url('admin/departemen')), formAwal: @js($formAwal) })">

    {{-- HEADER --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Departemen</h1>
            <p class="text-sm text-muted-foreground">Unit kerja yang menaungi posisi dan karyawan, juga dipakai sebagai label sesi tes.</p>
        </div>
        <x-ui.button @click="bukaForm('tambah', {})">
            <span class="material-symbols-outlined">add</span>Tambah Departemen
        </x-ui.button>
    </div>

    {{-- RINGKASAN --}}
    <x-ui.card class="overflow-hidden">
        <div class="grid grid-cols-2 gap-px bg-border lg:grid-cols-4">
            @foreach ([
                ['Departemen', $ringkasan->departemen, 'apartment', 'text-brand-indigo bg-brand-indigo/10', 'Unit kerja aktif'],
                ['Posisi', $ringkasan->posisi, 'work', 'text-brand-blue bg-brand-blue/10', 'Di semua departemen'],
                ['Karyawan', $ringkasan->karyawan, 'badge', 'text-brand-green-deep bg-brand-green/10', 'Tercatat di data karyawan'],
                ['Tanpa posisi', $ringkasan->kosong, 'warning', 'text-amber-700 bg-amber-100', 'Belum punya posisi'],
            ] as [$judul, $nilai, $ikon, $warna, $sub])
                <div class="flex items-center gap-3 bg-card px-4 py-4 sm:px-5">
                    <span class="hidden size-9 shrink-0 items-center justify-center rounded-lg sm:flex {{ $warna }}"><span class="material-symbols-outlined text-[20px]">{{ $ikon }}</span></span>
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium text-muted-foreground">{{ $judul }}</p>
                        <p class="text-xl font-semibold tabular-nums">{{ $angka($nilai) }}</p>
                        <p class="truncate text-xs text-muted-foreground">{{ $sub }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>

    {{-- DAFTAR --}}
    <x-ui.card>
        <form method="GET" action="{{ route('admin.departemen.index') }}" class="flex flex-wrap gap-2 border-b border-border p-4">
            <div class="relative min-w-0 flex-1 sm:max-w-sm">
                <span class="material-symbols-outlined pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[18px] text-muted-foreground">search</span>
                <x-ui.input type="search" name="cari" value="{{ $kataKunci }}" placeholder="Cari nama departemen" aria-label="Cari nama departemen" class="pl-9" />
            </div>
            <x-ui.button type="submit" variant="secondary">Cari</x-ui.button>
            @if ($kataKunci)
                <x-ui.button variant="ghost" :href="route('admin.departemen.index')"><span class="material-symbols-outlined">close</span>Reset</x-ui.button>
            @endif
        </form>

        <table class="w-full text-sm">
            <caption class="sr-only">Daftar departemen</caption>
            <thead>
                <tr class="border-b border-border">
                    <x-ui.th class="pl-4 lg:pl-5">Departemen</x-ui.th>
                    <x-ui.th class="hidden md:table-cell">Posisi</x-ui.th>
                    <x-ui.th class="hidden text-right sm:table-cell">Karyawan</x-ui.th>
                    <x-ui.th class="pr-4 text-right"><span class="sr-only">Aksi</span></x-ui.th>
                </tr>
            </thead>
            <tbody>
                @forelse ($departemen as $d)
                    @php
                        $dipakai = $d->posisi_count || $d->data_karyawan_count;
                        $alasan = collect([$d->posisi_count ? "{$d->posisi_count} posisi" : null, $d->data_karyawan_count ? "{$d->data_karyawan_count} karyawan" : null])->filter()->join(' dan ');
                    @endphp
                    <tr class="border-b border-border transition-colors last:border-0 hover:bg-muted/40">
                        <x-ui.td class="whitespace-normal! pl-4 lg:pl-5">
                            <div class="flex items-center gap-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg {{ $d->posisi_count ? 'bg-primary/10 text-primary' : 'bg-muted text-muted-foreground' }}">
                                    <span class="material-symbols-outlined text-[18px]">apartment</span>
                                </span>
                                <div class="min-w-0">
                                    <p class="font-medium">{{ $d->nama_departemen }}</p>
                                    <p class="text-xs text-muted-foreground md:hidden">{{ $d->posisi_count }} posisi · {{ $d->data_karyawan_count }} karyawan</p>
                                </div>
                            </div>
                        </x-ui.td>
                        <x-ui.td class="hidden whitespace-normal! md:table-cell">
                            @if ($d->posisi_count)
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @foreach ($d->posisi->take(3) as $p)
                                        <x-ui.badge variant="outline">{{ $p->nama_posisi }}</x-ui.badge>
                                    @endforeach
                                    <a href="{{ route('admin.posisi.index', ['departemen' => $d->id]) }}" class="text-xs font-medium text-primary hover:underline">
                                        {{ $d->posisi_count > 3 ? '+' . ($d->posisi_count - 3) . ' lainnya' : 'Lihat' }}
                                    </a>
                                </div>
                            @else
                                <a href="{{ route('admin.posisi.index') }}" class="text-xs text-muted-foreground hover:text-primary hover:underline">Belum ada posisi</a>
                            @endif
                        </x-ui.td>
                        <x-ui.td class="hidden text-right tabular-nums sm:table-cell">{{ $angka($d->data_karyawan_count) }}</x-ui.td>
                        <x-ui.td class="pr-4 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <x-ui.button variant="ghost" size="icon-sm" title="Ubah nama" @click="bukaForm('ubah', {{ Js::from(['id' => (string) $d->id, 'nama' => $d->nama_departemen]) }})">
                                    <span class="material-symbols-outlined">edit</span><span class="sr-only">Ubah {{ $d->nama_departemen }}</span>
                                </x-ui.button>
                                @if ($dipakai)
                                    <span class="inline-flex size-8 items-center justify-center text-muted-foreground/50" title="Masih dipakai {{ $alasan }}; tidak bisa dihapus">
                                        <span class="material-symbols-outlined text-[18px]">delete</span>
                                    </span>
                                @else
                                    <x-ui.button variant="ghost" size="icon-sm" class="hover:text-destructive" title="Hapus"
                                        @click="tanya({ judul: 'Hapus departemen', pesan: {{ Js::from('Departemen ' . $d->nama_departemen . ' akan dipindahkan ke Data Terhapus. Sesi tes yang memakainya sebagai label tidak lagi menampilkannya.') }}, url: {{ Js::from(route('admin.departemen.destroy', $d->id)) }} })">
                                        <span class="material-symbols-outlined">delete</span><span class="sr-only">Hapus {{ $d->nama_departemen }}</span>
                                    </x-ui.button>
                                @endif
                            </div>
                        </x-ui.td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            @if ($kataKunci)
                                <x-ui.empty icon="search_off" title="Tidak ada departemen yang cocok" description="Ubah kata kunci pencarian." />
                            @else
                                <x-ui.empty icon="apartment" title="Belum ada departemen" description="Tambahkan unit kerja sebelum membuat posisi.">
                                    <x-ui.button size="sm" @click="bukaForm('tambah', {})"><span class="material-symbols-outlined">add</span>Tambah Departemen</x-ui.button>
                                </x-ui.empty>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($departemen->hasPages())
            <div class="flex justify-center border-t border-border p-4">{{ $departemen->onEachSide(1)->links() }}</div>
        @endif
    </x-ui.card>

    {{-- MODAL TAMBAH / UBAH --}}
    <x-ui.dialog show="modalForm" maxWidth="sm:max-w-md">
        <div class="flex items-start gap-3 pr-6">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"><span class="material-symbols-outlined text-[20px]">apartment</span></span>
            <div class="grid gap-1">
                <h2 class="text-lg font-semibold leading-tight" x-text="mode === 'tambah' ? 'Tambah departemen' : 'Ubah departemen'"></h2>
                <p class="text-sm text-muted-foreground" x-text="mode === 'tambah' ? 'Posisi ditambahkan di menu Posisi setelah departemen dibuat.' : 'Nama baru langsung tampil di posisi, karyawan, dan sesi tes terkait.'"></p>
            </div>
        </div>
        <form method="POST" :action="mode === 'tambah' ? urlDasar : urlDasar + '/' + form.id" class="grid gap-5">
            @csrf
            <input type="hidden" name="_method" value="PATCH" :disabled="mode === 'tambah'">
            <input type="hidden" name="_form" :value="mode">
            <input type="hidden" name="id" :value="form.id">
            <x-ui.field label="Nama departemen" for="d-nama" error="nama_departemen">
                <x-ui.input id="d-nama" name="nama_departemen" required maxlength="100" x-model="form.nama" placeholder="Finance" autocomplete="off" />
            </x-ui.field>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <x-ui.button variant="outline" @click="modalForm = false">Batal</x-ui.button>
                <x-ui.button type="submit"><span class="material-symbols-outlined">save</span><span x-text="mode === 'tambah' ? 'Simpan' : 'Simpan perubahan'"></span></x-ui.button>
            </div>
        </form>
    </x-ui.dialog>

    @include('admin.alat-tes._konfirmasi')
</div>

<script>
function kelolaDepartemen(cfg) {
    return {
        ...cfg,
        modalForm: false, mode: 'tambah', form: { id: '', nama: '' },
        konfirmasi: { buka: false, judul: '', pesan: '', url: '', label: 'Hapus' },
        init() { if (cfg.formAwal) this.bukaForm(cfg.formAwal.mode, cfg.formAwal.data); },
        bukaForm(mode, data) { this.mode = mode; this.form = { id: '', nama: '', ...data }; this.modalForm = true; this.$nextTick(() => document.getElementById('d-nama')?.focus()); },
        tanya(opsi) { this.konfirmasi = { label: 'Hapus', ...opsi, buka: true }; },
    };
}
</script>
@endsection
