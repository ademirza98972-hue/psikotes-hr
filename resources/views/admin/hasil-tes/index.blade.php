@extends('layouts.admin', ['judulHalaman' => 'Hasil Tes'])

@section('content')
@use('App\Http\Controllers\Admin\HasilTesController')
@php
    $tgl = fn ($d) => $d ? \Carbon\Carbon::parse($d)->locale('id')->translatedFormat('j M Y') : '–';
    $badgeSesi = ['Aktif' => 'success', 'Belum Dimulai' => 'warning', 'Draft' => 'secondary', 'Selesai' => 'outline'];
    $badgePengerjaan = ['Selesai' => 'success', 'Belum Mengerjakan' => 'secondary'];
@endphp

<div class="mx-auto max-w-7xl space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Hasil Tes</h1>
            <p class="text-sm text-muted-foreground">Laporan psikogram peserta yang sudah menyelesaikan sesi tes.</p>
        </div>
        <nav class="inline-flex h-9 w-fit shrink-0 items-center rounded-lg bg-muted p-[3px] text-sm font-medium text-muted-foreground" aria-label="Tampilan">
            @foreach (['sesi' => ['Per sesi', 'event_note'], 'peserta' => ['Per peserta', 'person_search']] as $nilai => [$label, $ikon])
                @php $aktif = $tab === $nilai; @endphp
                <a href="{{ route('admin.hasil-tes.index', ['tab' => $nilai]) }}" @if ($aktif) aria-current="page" @endif
                   class="inline-flex h-full items-center gap-1.5 rounded-md px-3 transition-all {{ $aktif ? 'bg-background text-foreground shadow-sm' : 'hover:text-foreground' }}">
                    <span class="material-symbols-outlined text-[18px]">{{ $ikon }}</span>{{ $label }}
                </a>
            @endforeach
        </nav>
    </div>

@if ($tab === 'sesi')
    @if (! $sesi)
        <x-ui.card>
            <x-ui.empty icon="event_busy" title="Belum ada sesi tes" description="Hasil muncul setelah peserta menyelesaikan sesi yang dijadwalkan.">
                <x-ui.button size="sm" :href="route('admin.penjadwalan-tes.index')"><span class="material-symbols-outlined">calendar_month</span>Ke Penjadwalan Tes</x-ui.button>
            </x-ui.empty>
        </x-ui.card>
    @else
        @php
            $total = $peserta->count();
            $selesai = $peserta->where('status_pengerjaan', 'Selesai')->count();
            $ditandai = $peserta->where('log_mencurigakan_count', '>', 0)->count();
            $persen = $total ? round($selesai / $total * 100) : 0;
            $urlPdf = $peserta->where('status_pengerjaan', 'Selesai')
                ->mapWithKeys(fn ($p) => [(string) $p->user_id => route('admin.hasil-tes.exportPdf', [$sesi->id, $p->user_id])]);
        @endphp

        {{-- PILIH SESI --}}
        <x-ui.card class="flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between">
            <form method="GET" action="{{ route('admin.hasil-tes.index') }}" class="w-full lg:max-w-md">
                <x-ui.label for="pilih-sesi" class="mb-2">Sesi tes</x-ui.label>
                <x-ui.select id="pilih-sesi" name="sesi" onchange="this.form.submit()">
                    @foreach ($daftarSesi as $s)
                        <option value="{{ $s->id }}" @selected($s->id === $sesi->id)>{{ $s->nama_sesi }} · {{ $s->selesai_count }}/{{ $s->peserta_count }} selesai</option>
                    @endforeach
                </x-ui.select>
                <noscript><x-ui.button type="submit" size="sm" class="mt-2">Tampilkan</x-ui.button></noscript>
            </form>
            <div class="flex min-w-0 flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted-foreground">
                <x-ui.badge :variant="$badgeSesi[$sesi->status_display] ?? 'outline'">{{ $sesi->status_display }}</x-ui.badge>
                <span class="inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px]">date_range</span>{{ $tgl($sesi->tanggal_mulai) }} – {{ $tgl($sesi->tanggal_selesai) }}</span>
                <span class="inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px]">business</span>{{ $sesi->departemen->pluck('nama_departemen')->join(', ') ?: 'Lintas departemen' }}</span>
                <a href="{{ route('admin.penjadwalan-tes.detail', $sesi->id) }}" class="inline-flex items-center gap-1 font-medium text-primary hover:underline">
                    Kelola sesi<span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                </a>
            </div>
        </x-ui.card>

        {{-- RINGKASAN --}}
        <x-ui.card class="overflow-hidden">
            <div class="grid grid-cols-2 gap-px bg-border lg:grid-cols-4">
                @foreach ([
                    ['Peserta', $total, 'groups', 'text-brand-indigo bg-brand-indigo/10'],
                    ['Selesai', $selesai, 'task_alt', 'text-brand-green-deep bg-brand-green/10'],
                    ['Ditandai integritas', $ditandai, 'warning', 'text-amber-700 bg-amber-100'],
                ] as [$judul, $nilai, $ikon, $warna])
                    <div class="flex items-center gap-3 bg-card px-4 py-4 sm:px-5">
                        <span class="hidden size-9 shrink-0 items-center justify-center rounded-lg sm:flex {{ $warna }}"><span class="material-symbols-outlined text-[20px]">{{ $ikon }}</span></span>
                        <div><p class="text-xs font-medium text-muted-foreground">{{ $judul }}</p><p class="text-xl font-semibold tabular-nums">{{ $nilai }}</p></div>
                    </div>
                @endforeach
                <div class="grid content-center gap-2 bg-card px-4 py-4 sm:px-5">
                    <div class="flex items-center justify-between text-xs"><span class="font-medium text-muted-foreground">Penyelesaian</span><span class="font-semibold tabular-nums">{{ $persen }}%</span></div>
                    <x-ui.progress :value="$persen" />
                    <div class="flex flex-wrap gap-1">
                        @foreach ($sesi->alatTes as $alat)
                            <x-ui.badge variant="outline" class="font-mono" title="{{ $alat->nama }}">{{ $alat->kode }}</x-ui.badge>
                        @endforeach
                    </div>
                </div>
            </div>
        </x-ui.card>

        {{-- DAFTAR PESERTA --}}
        <x-ui.card x-data="{ url: {{ Js::from($urlPdf) }}, pilih: [],
                             get semua() { return Object.keys(this.url).length > 0 && this.pilih.length === Object.keys(this.url).length; },
                             unduh() { this.pilih.forEach((id, i) => setTimeout(() => { const a = document.createElement('a'); a.href = this.url[id]; a.download = ''; document.body.appendChild(a); a.click(); a.remove(); }, i * 600)); } }">
            <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
                <div>
                    <h2 class="font-semibold leading-none">Peserta sesi</h2>
                    <p class="mt-1.5 text-sm text-muted-foreground">Laporan tersedia untuk peserta berstatus Selesai.</p>
                </div>
                <x-ui.button variant="outline" size="sm" ::disabled="!pilih.length" @click="unduh()">
                    <span class="material-symbols-outlined">download</span><span x-text="pilih.length ? 'Unduh ' + pilih.length + ' PDF' : 'Unduh PDF terpilih'"></span>
                </x-ui.button>
            </div>
            @if ($peserta->isEmpty())
                <x-ui.empty icon="group_off" title="Belum ada peserta" description="Tambahkan peserta lewat halaman Penjadwalan Tes." class="border-t border-border" />
            @else
                <x-ui.table class="border-t border-border">
                    <thead><tr class="border-b border-border">
                        <x-ui.th class="w-10 pl-6"><x-ui.checkbox aria-label="Pilih semua yang selesai" ::checked="semua" @change="pilih = semua ? [] : Object.keys(url)" :disabled="$urlPdf->isEmpty()" /></x-ui.th>
                        <x-ui.th>Peserta</x-ui.th><x-ui.th>Departemen / posisi</x-ui.th><x-ui.th>Alat tes</x-ui.th><x-ui.th>Status</x-ui.th><x-ui.th class="pr-6"><span class="sr-only">Aksi</span></x-ui.th>
                    </tr></thead>
                    <tbody>
                        @foreach ($peserta as $p)
                            @php [$dept, $posisi] = HasilTesController::jabatan($p->user); $selesaiP = $p->status_pengerjaan === 'Selesai'; @endphp
                            <tr class="border-b border-border last:border-0 hover:bg-muted/40">
                                <x-ui.td class="pl-6">
                                    @if ($selesaiP)
                                        <x-ui.checkbox value="{{ $p->user_id }}" x-model="pilih" aria-label="Pilih {{ $p->user->name }}" />
                                    @endif
                                </x-ui.td>
                                <x-ui.td>
                                    <div class="flex items-center gap-3">
                                        <x-ui.avatar :name="$p->user->name" :src="$p->user->foto_profil ? asset('storage/' . $p->user->foto_profil) : null" />
                                        <div class="min-w-0">
                                            <p class="font-medium">{{ $p->user->name }}</p>
                                            <p class="text-xs capitalize text-muted-foreground">{{ $p->user->tipe_akun }}</p>
                                        </div>
                                    </div>
                                </x-ui.td>
                                <x-ui.td>
                                    <p>{{ $dept ?? '–' }}</p>
                                    <p class="text-xs text-muted-foreground">{{ $posisi ?? '–' }}</p>
                                </x-ui.td>
                                <x-ui.td>
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($p->alatTes as $alat)
                                            <x-ui.badge variant="outline" class="font-mono">{{ $alat->kode }}</x-ui.badge>
                                        @endforeach
                                    </div>
                                </x-ui.td>
                                <x-ui.td>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <x-ui.badge :variant="$badgePengerjaan[$p->status_pengerjaan] ?? 'warning'">{{ $p->status_pengerjaan }}</x-ui.badge>
                                        @if ($p->log_mencurigakan_count)
                                            <x-ui.badge variant="warning" title="{{ $p->log_mencurigakan_count }} kejadian mencurigakan saat tes"><span class="material-symbols-outlined text-[14px]">warning</span>{{ $p->log_mencurigakan_count }}</x-ui.badge>
                                        @endif
                                    </div>
                                    @if ($selesaiP && $p->tanggal_pengerjaan)
                                        <p class="mt-1 text-xs text-muted-foreground">{{ $tgl($p->tanggal_pengerjaan) }}</p>
                                    @endif
                                </x-ui.td>
                                <x-ui.td class="pr-6 text-right">
                                    @if ($selesaiP)
                                        <x-ui.button size="sm" :href="route('admin.hasil-tes.detail', [$sesi->id, $p->user_id])">Lihat hasil</x-ui.button>
                                    @else
                                        <span class="text-xs text-muted-foreground">Belum ada hasil</span>
                                    @endif
                                </x-ui.td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-ui.table>
            @endif
        </x-ui.card>
    @endif

@else
    {{-- PER PESERTA --}}
    <form method="GET" action="{{ route('admin.hasil-tes.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="hidden" name="tab" value="peserta">
        <div class="relative min-w-0 flex-1 sm:max-w-sm">
            <span class="material-symbols-outlined pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[18px] text-muted-foreground">search</span>
            <x-ui.input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama atau email peserta" class="pl-9" aria-label="Cari peserta" />
        </div>
        <x-ui.button type="submit" variant="secondary">Cari</x-ui.button>
        @if ($cari)
            <x-ui.button variant="ghost" :href="route('admin.hasil-tes.index', ['tab' => 'peserta'])">Reset</x-ui.button>
        @endif
        <p class="ml-auto text-sm text-muted-foreground">{{ $perPeserta->count() }} peserta</p>
    </form>

    @if ($perPeserta->isEmpty())
        <x-ui.card>
            <x-ui.empty icon="person_off" :title="$cari ? 'Tidak ada peserta yang cocok' : 'Belum ada peserta'" :description="$cari ? 'Ubah kata kunci pencarian.' : 'Peserta muncul setelah ditambahkan ke sesi tes.'" />
        </x-ui.card>
    @else
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            @foreach ($perPeserta as $row)
                @php
                    $u = $row['user'];
                    [$dept, $posisi] = HasilTesController::jabatan($u);
                    $nSelesai = $row['sesi']->where('status_pengerjaan', 'Selesai')->count();
                @endphp
                <x-ui.card class="flex flex-col">
                    <div class="flex items-start gap-3 p-5 pb-3">
                        <x-ui.avatar :name="$u->name" :src="$u->foto_profil ? asset('storage/' . $u->foto_profil) : null" size="size-10" />
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-semibold leading-tight">{{ $u->name }}</p>
                                <x-ui.badge variant="secondary" class="capitalize">{{ $u->tipe_akun }}</x-ui.badge>
                            </div>
                            <p class="mt-1 truncate text-xs text-muted-foreground">{{ collect([$dept, $posisi])->filter()->join(' · ') ?: $u->email }}</p>
                        </div>
                        <p class="shrink-0 text-xs text-muted-foreground"><span class="font-semibold text-foreground tabular-nums">{{ $nSelesai }}</span>/{{ $row['sesi']->count() }} selesai</p>
                    </div>
                    <ul class="mx-5 mb-5 divide-y divide-border rounded-lg border border-border">
                        @foreach ($row['sesi'] as $p)
                            <li class="flex items-center justify-between gap-3 px-3 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium">{{ $p->sesiTes->nama_sesi }}</p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ $p->status_pengerjaan }}@if ($p->status_pengerjaan === 'Selesai' && $p->tanggal_pengerjaan) · {{ $tgl($p->tanggal_pengerjaan) }}@endif
                                    </p>
                                </div>
                                @if ($p->status_pengerjaan === 'Selesai')
                                    <x-ui.button variant="outline" size="sm" :href="route('admin.hasil-tes.detail', [$p->sesi_tes_id, $p->user_id])">Lihat hasil</x-ui.button>
                                @else
                                    <x-ui.button variant="ghost" size="sm" :href="route('admin.hasil-tes.index', ['sesi' => $p->sesi_tes_id])">Lihat sesi</x-ui.button>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endforeach
        </div>
    @endif
@endif
</div>
@endsection
