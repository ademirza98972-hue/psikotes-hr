@extends('layouts.admin', ['judulHalaman' => 'Aktivitas Terbaru'])

@section('content')
@php
    $tipe = ['karyawan' => ['Karyawan', 'info'], 'kandidat' => ['Kandidat', 'success'], 'custom' => ['Admin/Staff', 'netral']];
    $status = ['aktif' => ['Aktif', 'success'], 'menunggu_verifikasi' => ['Menunggu', 'warning'], 'ditolak' => ['Ditolak', 'danger'], 'nonaktif' => ['Nonaktif', 'netral']];
@endphp

<div class="mx-auto max-w-7xl space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Aktivitas Terbaru</h1>
            <p class="text-sm text-muted-foreground">Daftar seluruh pengguna sistem dari semua tipe akun, terbaru di atas.</p>
        </div>
        <x-ui.button variant="outline" :href="route('admin.dashboard')"><span class="material-symbols-outlined">arrow_back</span>Kembali ke Dashboard</x-ui.button>
    </div>

    <x-ui.card class="overflow-hidden">
        <form method="GET" action="{{ route('admin.aktivitas.index') }}" class="flex flex-wrap items-center gap-2 border-b border-border p-4">
            <label class="relative min-w-[14rem] flex-1">
                <span class="sr-only">Cari nama atau email</span>
                <span class="material-symbols-outlined pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[18px] text-muted-foreground">search</span>
                <x-ui.input type="search" name="cari" :value="$kataKunci" placeholder="Cari nama atau email" class="pl-9" />
            </label>
            <x-ui.button type="submit" variant="secondary">Cari</x-ui.button>
            @if ($kataKunci)
                <x-ui.button variant="ghost" :href="route('admin.aktivitas.index')">Reset</x-ui.button>
            @endif
        </form>

        <x-ui.table>
            <thead><tr class="border-b border-border bg-muted/50">
                <x-ui.th class="w-14 pl-4 text-center">No.</x-ui.th>
                <x-ui.th>Nama</x-ui.th>
                <x-ui.th>Email</x-ui.th>
                <x-ui.th>Tipe akun</x-ui.th>
                <x-ui.th>Status</x-ui.th>
                <x-ui.th class="pr-4 text-right">Dibuat</x-ui.th>
            </tr></thead>
            <tbody>
                @forelse ($aktivitas as $u)
                    @php [$labelTipe, $varTipe] = $tipe[$u->tipe_akun] ?? [ucfirst($u->tipe_akun ?? '-'), 'netral']; [$labelStatus, $varStatus] = $status[$u->status] ?? [$u->status, 'netral']; @endphp
                    <tr class="border-b border-border transition-colors last:border-0 hover:bg-muted/40">
                        <x-ui.td class="pl-4 text-center tabular-nums text-muted-foreground">{{ ($aktivitas->currentPage() - 1) * $aktivitas->perPage() + $loop->iteration }}</x-ui.td>
                        <x-ui.td class="font-medium">{{ $u->name }}</x-ui.td>
                        <x-ui.td class="text-muted-foreground">{{ $u->email ?: '–' }}</x-ui.td>
                        <x-ui.td><x-ui.badge :variant="$varTipe">{{ $labelTipe }}</x-ui.badge></x-ui.td>
                        <x-ui.td><x-ui.badge :variant="$varStatus">{{ $labelStatus }}</x-ui.badge></x-ui.td>
                        <x-ui.td class="pr-4 text-right">
                            <div class="font-medium">{{ $u->created_at->locale('id')->translatedFormat('j M Y') }}</div>
                            <div class="text-xs text-muted-foreground">{{ $u->created_at->format('H:i') }}</div>
                        </x-ui.td>
                    </tr>
                @empty
                    <tr><td colspan="6">
                        <x-ui.empty icon="search_off" title="Tidak ada hasil yang cocok" description="Coba ubah kata kunci pencarian.">
                            <x-ui.button size="sm" variant="outline" :href="route('admin.aktivitas.index')">Reset filter</x-ui.button>
                        </x-ui.empty>
                    </td></tr>
                @endforelse
            </tbody>
        </x-ui.table>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border px-4 py-3">
            <p class="text-xs text-muted-foreground">
                Menampilkan <span class="font-medium text-foreground">{{ $aktivitas->firstItem() ?? 0 }}–{{ $aktivitas->lastItem() ?? 0 }}</span>
                dari <span class="font-medium text-foreground">{{ $aktivitas->total() }}</span> pengguna
            </p>
            @if ($aktivitas->hasPages())
                {{ $aktivitas->links() }}
            @endif
        </div>
    </x-ui.card>
</div>
@endsection
