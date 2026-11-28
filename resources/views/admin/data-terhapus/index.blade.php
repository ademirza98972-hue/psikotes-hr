@extends('layouts.admin', ['judulHalaman' => 'Data Terhapus'])

@section('content')
@php
    $label = strtolower($konfigAktif['label']);
    // Kolom per jenis: [judul, sub-judul, keterangan]
    $baris = fn ($item) => match ($jenisAktif) {
        'karyawan'      => [$item->name, $item->email, $item->dataKaryawan?->no_hp],
        'kandidat'      => [$item->name, $item->email, $item->profilKandidat?->no_hp],
        'admin'         => [$item->name, $item->email, $item->peran?->nama_peran],
        'data_karyawan' => [$item->nama_karyawan, $item->nik_karyawan, collect([$item->departemen?->nama_departemen, $item->posisi?->nama_posisi])->filter()->join(' · ')],
        'departemen'    => [$item->nama_departemen, null, "{$item->posisi_count} posisi"],
        'posisi'        => [$item->nama_posisi, null, $item->departemen ? $item->departemen->nama_departemen . ($item->departemen->trashed() ? ' (terhapus)' : '') : null],
        'peran'         => [$item->nama_peran, $item->deskripsi, "{$item->pengguna_count} pengguna"],
        'alat_tes'      => [$item->nama, $item->kode, $item->format_dasar],
    };
    $judulKeterangan = ['karyawan' => 'No HP', 'kandidat' => 'No HP', 'admin' => 'Peran', 'data_karyawan' => 'Penempatan', 'departemen' => 'Posisi terkait', 'posisi' => 'Departemen', 'peran' => 'Pengguna', 'alat_tes' => 'Format dasar'][$jenisAktif];
@endphp

<div class="mx-auto max-w-7xl space-y-6"
     x-data="{ konfirmasi: { buka: false, judul: '', pesan: '', url: '' }, tanya(opsi) { this.konfirmasi = { ...opsi, buka: true }; } }">

    {{-- HEADER --}}
    <div class="space-y-1">
        <h1 class="text-2xl font-semibold tracking-tight">Data Terhapus</h1>
        <p class="text-sm text-muted-foreground">Pulihkan data yang terhapus atau hapus permanen bila sudah tidak diperlukan.</p>
    </div>

    <x-ui.alert variant="warning" icon="warning" title="Penghapusan otomatis">
        Data yang berada di sini lebih dari 30 hari akan dihapus permanen oleh sistem dan tidak dapat dipulihkan.
    </x-ui.alert>

    {{-- JENIS DATA --}}
    <nav class="overflow-x-auto" aria-label="Jenis data">
        <div class="inline-flex h-9 items-center rounded-lg bg-muted p-[3px] text-muted-foreground">
            @foreach ($daftarJenis as $key => $konfig)
                <a href="{{ route('admin.data-terhapus.index', ['jenis' => $key]) }}" @if ($jenisAktif === $key) aria-current="page" @endif
                   class="inline-flex h-full items-center gap-1.5 whitespace-nowrap rounded-md px-3 text-sm font-medium transition-all {{ $jenisAktif === $key ? 'bg-background text-foreground shadow-sm' : 'hover:text-foreground' }}">
                    <span class="material-symbols-outlined text-[16px]">{{ $konfig['ikon'] }}</span>{{ $konfig['label'] }}
                    @if ($badgeCounts[$key])
                        <x-ui.badge variant="secondary" class="px-1.5 tabular-nums">{{ $badgeCounts[$key] }}</x-ui.badge>
                    @endif
                </a>
            @endforeach
        </div>
    </nav>

    {{-- DAFTAR --}}
    <x-ui.card>
        <table class="w-full text-sm">
            <caption class="sr-only">Daftar {{ $label }} terhapus</caption>
            <thead>
                <tr class="border-b border-border">
                    <x-ui.th class="pl-4 lg:pl-5">{{ $konfigAktif['label'] }}</x-ui.th>
                    <x-ui.th class="hidden md:table-cell">{{ $judulKeterangan }}</x-ui.th>
                    <x-ui.th class="hidden sm:table-cell">Dihapus</x-ui.th>
                    <x-ui.th class="pr-4 text-right"><span class="sr-only">Aksi</span></x-ui.th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    @php [$judul, $sub, $keterangan] = $baris($item); @endphp
                    <tr class="border-b border-border transition-colors last:border-0 hover:bg-muted/40">
                        <x-ui.td class="whitespace-normal! pl-4 lg:pl-5">
                            <div class="flex items-center gap-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                    <span class="material-symbols-outlined text-[18px]">{{ $konfigAktif['ikon'] }}</span>
                                </span>
                                <div class="min-w-0">
                                    <p class="font-medium">{{ $judul }}</p>
                                    @if ($sub)<p class="line-clamp-1 text-xs text-muted-foreground">{{ $sub }}</p>@endif
                                    <p class="text-xs text-muted-foreground md:hidden">{{ $keterangan ?: '-' }}</p>
                                </div>
                            </div>
                        </x-ui.td>
                        <x-ui.td class="hidden whitespace-normal! text-muted-foreground md:table-cell">{{ $keterangan ?: '-' }}</x-ui.td>
                        <x-ui.td class="hidden sm:table-cell">
                            <p title="{{ $item->deleted_at?->format('d M Y H:i') }}">{{ $item->deleted_at?->diffForHumans() ?? '-' }}</p>
                            <p class="text-xs text-muted-foreground">oleh {{ $item->deletedBy?->name ?? 'sistem' }}</p>
                        </x-ui.td>
                        <x-ui.td class="pr-4 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <form method="POST" action="{{ route('admin.data-terhapus.pulihkan', ['jenis' => $jenisAktif, 'id' => $item->id]) }}">
                                    @csrf
                                    <x-ui.button type="submit" variant="outline" size="sm"><span class="material-symbols-outlined">restore_from_trash</span>Pulihkan</x-ui.button>
                                </form>
                                <x-ui.button variant="ghost" size="icon-sm" class="hover:text-destructive" title="Hapus permanen"
                                    @click="tanya({ judul: 'Hapus permanen', pesan: {{ Js::from($konfigAktif['label'] . ' ' . $judul . ' akan dihapus selamanya dan tidak dapat dipulihkan.') }}, url: {{ Js::from(route('admin.data-terhapus.hapus-permanen', ['jenis' => $jenisAktif, 'id' => $item->id])) }} })">
                                    <span class="material-symbols-outlined">delete_forever</span><span class="sr-only">Hapus permanen {{ $judul }}</span>
                                </x-ui.button>
                            </div>
                        </x-ui.td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <x-ui.empty icon="delete_sweep" title="Tidak ada {{ $label }} terhapus" description="Data yang dihapus dari menu {{ $konfigAktif['label'] }} akan muncul di sini." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($items->hasPages())
            <div class="flex justify-center border-t border-border p-4">{{ $items->onEachSide(1)->links() }}</div>
        @endif
    </x-ui.card>

    {{-- KONFIRMASI HAPUS PERMANEN --}}
    <x-ui.dialog show="konfirmasi.buka" maxWidth="sm:max-w-md">
        <div class="flex gap-4">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-destructive/10 text-destructive">
                <span class="material-symbols-outlined text-[20px]">delete_forever</span>
            </span>
            <div class="grid gap-1.5 pr-4">
                <h2 class="text-lg font-semibold leading-tight" x-text="konfirmasi.judul"></h2>
                <p class="text-sm text-muted-foreground" x-text="konfirmasi.pesan"></p>
            </div>
        </div>
        <form method="POST" :action="konfirmasi.url" class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            @csrf
            <x-ui.button variant="outline" @click="konfirmasi.buka = false">Batal</x-ui.button>
            <x-ui.button type="submit" variant="destructive">Hapus permanen</x-ui.button>
        </form>
    </x-ui.dialog>
</div>
@endsection
