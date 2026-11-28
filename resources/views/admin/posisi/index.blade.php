@extends('layouts.admin', ['judulHalaman' => 'Posisi'])

@section('content')
@php
    $angka = fn ($n) => number_format((int) $n, 0, ',', '.');
    $adaFilter = $kataKunci || $filterDepartemen;
    // Form yang dibuka saat halaman dimuat: isian lama (validasi gagal)
    $formAwal = old('_form') ? ['mode' => old('_form'), 'data' => [
        'id' => (string) old('id', ''), 'nama' => old('nama_posisi', ''), 'departemen_id' => (string) old('departemen_id', ''),
    ]] : null;
    $deptTerpilih = $filterDepartemen ? $departemen->firstWhere('id', (int) $filterDepartemen) : null;
@endphp

<div class="mx-auto max-w-7xl space-y-6"
     x-data="kelolaPosisi({ urlDasar: @js(url('admin/posisi')), formAwal: @js($formAwal), deptAwal: @js((string) ($filterDepartemen ?? '')) })">

    {{-- HEADER --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Posisi</h1>
            <p class="text-sm text-muted-foreground">Jabatan di setiap departemen. Dipakai di data karyawan dan sebagai posisi yang dilamar kandidat.</p>
        </div>
        <x-ui.button @click="bukaForm('tambah', { departemen_id: deptAwal })" :disabled="$departemen->isEmpty()">
            <span class="material-symbols-outlined">add</span>Tambah Posisi
        </x-ui.button>
    </div>

    {{-- RINGKASAN --}}
    <x-ui.card class="overflow-hidden">
        <div class="grid grid-cols-2 gap-px bg-border lg:grid-cols-4">
            @foreach ([
                ['Posisi', $ringkasan->posisi, 'work', 'text-brand-indigo bg-brand-indigo/10', $departemen->count() . ' departemen'],
                ['Karyawan', $ringkasan->karyawan, 'badge', 'text-brand-green-deep bg-brand-green/10', 'Menempati posisi'],
                ['Kandidat', $ringkasan->kandidat, 'person_search', 'text-brand-blue bg-brand-blue/10', 'Melamar posisi'],
                ['Belum terisi', $ringkasan->kosong, 'hourglass_empty', 'text-amber-700 bg-amber-100', 'Tanpa karyawan & kandidat'],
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

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[16rem_minmax(0,1fr)]">

        {{-- SARING DEPARTEMEN --}}
        <x-ui.card class="overflow-hidden lg:sticky lg:top-4">
            <p class="px-4 pb-1 pt-4 text-xs font-semibold uppercase tracking-wider text-muted-foreground">Departemen</p>
            <nav class="flex gap-1 overflow-x-auto p-1.5 lg:grid lg:overflow-visible" aria-label="Saring departemen">
                @foreach ([null => ['Semua departemen', $ringkasan->posisi]] + $departemen->mapWithKeys(fn ($d) => [$d->id => [$d->nama_departemen, $d->posisi_count]])->all() as $id => [$nama, $jumlah])
                    @php $aktif = (string) $filterDepartemen === (string) $id; @endphp
                    <a href="{{ route('admin.posisi.index', array_filter(['departemen' => $id, 'cari' => $kataKunci])) }}" @if ($aktif) aria-current="page" @endif
                       class="flex shrink-0 items-center justify-between gap-3 whitespace-nowrap rounded-md px-3 py-2 text-sm transition-colors {{ $aktif ? 'bg-muted font-medium' : 'text-muted-foreground hover:bg-muted/50 hover:text-foreground' }}">
                        <span class="truncate">{{ $nama }}</span>
                        <span class="text-xs tabular-nums text-muted-foreground">{{ $jumlah }}</span>
                    </a>
                @endforeach
            </nav>
        </x-ui.card>

        {{-- DAFTAR --}}
        <x-ui.card class="min-w-0">
            <form method="GET" action="{{ route('admin.posisi.index') }}" class="flex flex-wrap gap-2 border-b border-border p-4">
                @if ($filterDepartemen)<input type="hidden" name="departemen" value="{{ $filterDepartemen }}">@endif
                <div class="relative min-w-0 flex-1 sm:max-w-sm">
                    <span class="material-symbols-outlined pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[18px] text-muted-foreground">search</span>
                    <x-ui.input type="search" name="cari" value="{{ $kataKunci }}" placeholder="Cari nama posisi" aria-label="Cari nama posisi" class="pl-9" />
                </div>
                <x-ui.button type="submit" variant="secondary">Cari</x-ui.button>
                @if ($adaFilter)
                    <x-ui.button variant="ghost" :href="route('admin.posisi.index')"><span class="material-symbols-outlined">close</span>Reset</x-ui.button>
                @endif
            </form>

            <table class="w-full text-sm">
                <caption class="sr-only">Daftar posisi{{ $deptTerpilih ? ' di ' . $deptTerpilih->nama_departemen : '' }}</caption>
                <thead>
                    <tr class="border-b border-border">
                        <x-ui.th class="pl-4 lg:pl-5">Posisi</x-ui.th>
                        <x-ui.th class="hidden md:table-cell">Departemen</x-ui.th>
                        <x-ui.th class="hidden text-right sm:table-cell">Karyawan</x-ui.th>
                        <x-ui.th class="hidden text-right sm:table-cell">Kandidat</x-ui.th>
                        <x-ui.th class="pr-4 text-right"><span class="sr-only">Aksi</span></x-ui.th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($posisi as $p)
                        @php
                            $alasan = collect([$p->karyawan_count ? "{$p->karyawan_count} karyawan" : null, $p->kandidat_count ? "{$p->kandidat_count} kandidat" : null])->filter()->join(' dan ');
                        @endphp
                        <tr class="border-b border-border transition-colors last:border-0 hover:bg-muted/40">
                            <x-ui.td class="whitespace-normal! pl-4 lg:pl-5">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg {{ $alasan ? 'bg-primary/10 text-primary' : 'bg-muted text-muted-foreground' }}">
                                        <span class="material-symbols-outlined text-[18px]">work</span>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-medium">{{ $p->nama_posisi }}</p>
                                        <p class="text-xs text-muted-foreground md:hidden">{{ $p->departemen?->nama_departemen }} · {{ $p->karyawan_count }} karyawan · {{ $p->kandidat_count }} kandidat</p>
                                    </div>
                                </div>
                            </x-ui.td>
                            <x-ui.td class="hidden md:table-cell">
                                <a href="{{ route('admin.posisi.index', ['departemen' => $p->departemen_id]) }}" class="hover:underline">{{ $p->departemen?->nama_departemen ?? '–' }}</a>
                            </x-ui.td>
                            <x-ui.td class="hidden text-right tabular-nums sm:table-cell {{ $p->karyawan_count ? '' : 'text-muted-foreground' }}">{{ $p->karyawan_count }}</x-ui.td>
                            <x-ui.td class="hidden text-right tabular-nums sm:table-cell {{ $p->kandidat_count ? '' : 'text-muted-foreground' }}">{{ $p->kandidat_count }}</x-ui.td>
                            <x-ui.td class="pr-4 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <x-ui.button variant="ghost" size="icon-sm" title="Ubah" @click="bukaForm('ubah', {{ Js::from(['id' => (string) $p->id, 'nama' => $p->nama_posisi, 'departemen_id' => (string) $p->departemen_id]) }})">
                                        <span class="material-symbols-outlined">edit</span><span class="sr-only">Ubah {{ $p->nama_posisi }}</span>
                                    </x-ui.button>
                                    @if ($alasan)
                                        <span class="inline-flex size-8 items-center justify-center text-muted-foreground/50" title="Masih dipakai {{ $alasan }}; tidak bisa dihapus">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </span>
                                    @else
                                        <x-ui.button variant="ghost" size="icon-sm" class="hover:text-destructive" title="Hapus"
                                            @click="tanya({ judul: 'Hapus posisi', pesan: {{ Js::from('Posisi ' . $p->nama_posisi . ' akan dipindahkan ke Data Terhapus.') }}, url: {{ Js::from(route('admin.posisi.destroy', $p->id)) }} })">
                                            <span class="material-symbols-outlined">delete</span><span class="sr-only">Hapus {{ $p->nama_posisi }}</span>
                                        </x-ui.button>
                                    @endif
                                </div>
                            </x-ui.td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                @if ($kataKunci)
                                    <x-ui.empty icon="search_off" title="Tidak ada posisi yang cocok" description="Ubah kata kunci pencarian." />
                                @else
                                    <x-ui.empty icon="work" title="Belum ada posisi" description="{{ $deptTerpilih ? 'Departemen ini belum punya posisi.' : 'Tambahkan posisi pertama.' }}">
                                        <x-ui.button size="sm" @click="bukaForm('tambah', { departemen_id: deptAwal })"><span class="material-symbols-outlined">add</span>Tambah Posisi</x-ui.button>
                                    </x-ui.empty>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if ($posisi->hasPages())
                <div class="flex justify-center border-t border-border p-4">{{ $posisi->onEachSide(1)->links() }}</div>
            @endif
        </x-ui.card>
    </div>

    {{-- MODAL TAMBAH / UBAH --}}
    <x-ui.dialog show="modalForm" maxWidth="sm:max-w-md">
        <div class="flex items-start gap-3 pr-6">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"><span class="material-symbols-outlined text-[20px]">work</span></span>
            <div class="grid gap-1">
                <h2 class="text-lg font-semibold leading-tight" x-text="mode === 'tambah' ? 'Tambah posisi' : 'Ubah posisi'"></h2>
                <p class="text-sm text-muted-foreground">Nama posisi harus unik di semua departemen.</p>
            </div>
        </div>
        <form method="POST" :action="mode === 'tambah' ? urlDasar : urlDasar + '/' + form.id" class="grid gap-5">
            @csrf
            <input type="hidden" name="_method" value="PATCH" :disabled="mode === 'tambah'">
            <input type="hidden" name="_form" :value="mode">
            <input type="hidden" name="id" :value="form.id">
            <x-ui.field label="Departemen" for="p-dept" error="departemen_id">
                <x-ui.select id="p-dept" name="departemen_id" required x-model="form.departemen_id">
                    <option value="" disabled>Pilih departemen</option>
                    @foreach ($departemen as $d)
                        <option value="{{ $d->id }}">{{ $d->nama_departemen }}</option>
                    @endforeach
                </x-ui.select>
            </x-ui.field>
            <x-ui.field label="Nama posisi" for="p-nama" error="nama_posisi">
                <x-ui.input id="p-nama" name="nama_posisi" required maxlength="100" x-model="form.nama" placeholder="Accounting Staff" autocomplete="off" />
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
function kelolaPosisi(cfg) {
    const kosong = () => ({ id: '', nama: '', departemen_id: '' });
    return {
        ...cfg,
        modalForm: false, mode: 'tambah', form: kosong(),
        konfirmasi: { buka: false, judul: '', pesan: '', url: '', label: 'Hapus' },
        init() { if (cfg.formAwal) this.bukaForm(cfg.formAwal.mode, cfg.formAwal.data); },
        bukaForm(mode, data) { this.mode = mode; this.form = { ...kosong(), ...data }; this.modalForm = true; this.$nextTick(() => document.getElementById('p-nama')?.focus()); },
        tanya(opsi) { this.konfirmasi = { label: 'Hapus', ...opsi, buka: true }; },
    };
}
</script>
@endsection
