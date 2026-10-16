@extends('layouts.peserta', ['judulHalaman' => 'Dashboard'])

@php
    use Carbon\Carbon;

    Carbon::setLocale('id');
    $jam = (int) now()->hour;
    $sapaan = match (true) {
        $jam >= 4 && $jam < 11 => 'Selamat pagi',
        $jam >= 11 && $jam < 15 => 'Selamat siang',
        $jam >= 15 && $jam < 18 => 'Selamat sore',
        default => 'Selamat malam',
    };
    $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');
    $today = Carbon::today();
    $tgl = fn ($d) => Carbon::parse($d)->translatedFormat('j M Y');
    $sisaHari = fn ($s) => (int) $today->diffInDays(Carbon::parse($s['tanggal_selesai']), false);

    $allSesi = collect($sesiTes);
    $selesaiSesi = fn ($s) => $s['status_pengerjaan'] === 'Selesai' || $s['status_sesi'] === 'Selesai';

    // Yang bisa dikerjakan sekarang di atas (tenggat terdekat dulu), lalu yang belum dibuka
    $sesiAktif = $allSesi->reject($selesaiSesi)
        ->sortBy(fn ($s) => ($s['status_sesi'] === 'Aktif' ? '0' : '1') . Carbon::parse($s['status_sesi'] === 'Aktif' ? $s['tanggal_selesai'] : $s['tanggal_mulai'])->format('Ymd'))
        ->values();
    $sesiRiwayat = $allSesi->filter($selesaiSesi)->values();

    $bisaDikerjakan = $sesiAktif->where('status_sesi', 'Aktif');
    $mendesak = $bisaDikerjakan->filter(fn ($s) => $sisaHari($s) <= 2)->count();
    $selesai = $allSesi->where('status_pengerjaan', 'Selesai')->count();
    $total = $allSesi->count();
    $persen = $total > 0 ? round($selesai / $total * 100) : 0;
    $kelilingCincin = 2 * M_PI * 44;

    // Tes yang paling perlu dibuka: yang sedang berjalan, lalu tenggat terdekat
    $berikutnya = $bisaDikerjakan->firstWhere('status_pengerjaan', 'Sedang Berjalan') ?? $bisaDikerjakan->first();
    $ruteTes = fn ($s) => $s['status_pengerjaan'] === 'Sedang Berjalan'
        ? route('peserta.tes.kerjakan', $s['id'])
        : route('peserta.tes.instruksi', $s['id']);
@endphp

@section('content')
<div class="mx-auto max-w-5xl space-y-6">

    {{-- HERO --}}
    <section class="relative overflow-hidden rounded-2xl bg-brand-ink text-white shadow-sm">
        <div class="bg-brand-gradient h-1"></div>
        <svg class="pointer-events-none absolute -right-24 -top-28 size-[26rem] text-brand-green opacity-25 sm:-right-10" viewBox="0 0 400 400" fill="none" aria-hidden="true">
            <circle cx="200" cy="200" r="190" stroke="currentColor" stroke-width="2" stroke-dasharray="820 400" transform="rotate(-30 200 200)" />
            <circle cx="200" cy="200" r="165" stroke="currentColor" stroke-width="6" stroke-dasharray="640 400" transform="rotate(10 200 200)" />
            <circle cx="200" cy="200" r="138" stroke="currentColor" stroke-width="3" stroke-dasharray="520 400" transform="rotate(50 200 200)" />
            <circle cx="200" cy="200" r="112" stroke="currentColor" stroke-width="8" stroke-dasharray="400 400" transform="rotate(95 200 200)" />
        </svg>

        <div class="relative flex flex-col gap-6 p-5 sm:p-7 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-xl space-y-3">
                <p class="flex items-center gap-2 text-xs font-medium uppercase tracking-[0.12em] text-white/60">
                    <span class="material-symbols-outlined text-[16px]">calendar_today</span>{{ $tanggalHariIni }}
                </p>
                <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ $sapaan }}, {{ $pengguna->name }}</h1>
                <p class="text-sm leading-relaxed text-white/70">
                    @if ($total === 0)
                        Belum ada tes yang ditugaskan kepada Anda. Tes akan muncul di sini setelah HR menjadwalkannya.
                    @elseif ($bisaDikerjakan->isEmpty())
                        Tidak ada tes yang perlu dikerjakan sekarang.
                        @if ($sesiAktif->isNotEmpty()) <span class="font-semibold text-white">{{ $sesiAktif->count() }} sesi</span> akan dibuka sesuai jadwal. @endif
                    @else
                        Ada <span class="font-semibold text-white">{{ $bisaDikerjakan->count() }} sesi tes</span> yang bisa Anda kerjakan sekarang{{ $mendesak ? ',' : '.' }}
                        @if ($mendesak)<span class="font-semibold text-amber-300">{{ $mendesak }} di antaranya berakhir dalam 2 hari.</span>@endif
                    @endif
                </p>
                <div class="flex flex-wrap gap-2 pt-1">
                    @if ($berikutnya)
                        <a href="{{ $ruteTes($berikutnya) }}" class="inline-flex h-9 items-center gap-2 rounded-md bg-brand-green px-4 text-sm font-medium text-white shadow-xs transition-colors hover:bg-brand-green-deep focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                            <span class="material-symbols-outlined text-[18px]">play_arrow</span>
                            {{ $berikutnya['status_pengerjaan'] === 'Sedang Berjalan' ? 'Lanjutkan Tes' : 'Mulai Tes' }}
                        </a>
                    @endif
                    <a href="{{ route('peserta.panduan') }}" class="inline-flex h-9 items-center gap-2 rounded-md border border-white/20 bg-white/5 px-4 text-sm font-medium text-white transition-colors hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        <span class="material-symbols-outlined text-[18px]">menu_book</span>Panduan Tes
                    </a>
                </div>
            </div>

            <div class="flex items-center gap-4 rounded-xl border border-white/10 bg-white/5 p-4 backdrop-blur-sm lg:shrink-0">
                <div class="relative size-24 shrink-0">
                    <svg viewBox="0 0 100 100" class="size-full -rotate-90" aria-hidden="true">
                        <circle cx="50" cy="50" r="44" fill="none" stroke="currentColor" stroke-width="8" class="text-white/10" />
                        <circle cx="50" cy="50" r="44" fill="none" stroke="var(--brand-green)" stroke-width="8" stroke-linecap="round"
                                stroke-dasharray="{{ $kelilingCincin }}" stroke-dashoffset="{{ $kelilingCincin * (1 - $persen / 100) }}" />
                    </svg>
                    <span class="absolute inset-0 flex items-center justify-center text-xl font-semibold tabular-nums">{{ $persen }}%</span>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium">Progres tes Anda</p>
                    <p class="text-xs leading-relaxed text-white/60">{{ $selesai }} dari {{ $total }} sesi<br>sudah selesai dikerjakan</p>
                </div>
            </div>
        </div>
    </section>

    @if ($pengguna->status === 'menunggu_verifikasi')
        <x-ui.alert variant="warning" icon="hourglass_top" title="Akun menunggu verifikasi">
            HR perlu memverifikasi akun Anda sebelum tes bisa dikerjakan.
        </x-ui.alert>
    @endif

    {{-- PERLU DIKERJAKAN --}}
    <section id="sesi-aktif" class="scroll-mt-20 space-y-3">
        <div class="flex items-center gap-2">
            <h2 class="text-base font-semibold">Perlu Dikerjakan</h2>
            @if ($sesiAktif->isNotEmpty())
                <x-ui.badge variant="secondary" class="tabular-nums">{{ $sesiAktif->count() }}</x-ui.badge>
            @endif
        </div>

        @forelse ($sesiAktif as $sesi)
            @php
                $dibuka = $sesi['status_sesi'] === 'Aktif';
                $berjalan = $sesi['status_pengerjaan'] === 'Sedang Berjalan';
                $sisa = $sisaHari($sesi);
                $sisaMulai = (int) $today->diffInDays(Carbon::parse($sesi['tanggal_mulai']), false);
            @endphp
            <x-ui.card class="relative overflow-hidden p-4 sm:p-5">
                @if ($dibuka)
                    <span class="absolute inset-y-0 left-0 w-1 {{ $sisa <= 2 ? 'bg-amber-400' : 'bg-brand-green' }}" aria-hidden="true"></span>
                @endif
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg {{ $dibuka ? 'bg-brand-green/10 text-brand-green-deep' : 'bg-muted text-muted-foreground' }}">
                            <span class="material-symbols-outlined text-[20px]">{{ $berjalan ? 'pending_actions' : ($dibuka ? 'assignment' : 'event_upcoming') }}</span>
                        </span>
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-semibold leading-tight">{{ $sesi['nama_sesi'] }}</h3>
                                @if (! $dibuka)
                                    <x-ui.badge variant="outline">Belum dibuka</x-ui.badge>
                                @elseif ($berjalan)
                                    <x-ui.badge variant="default"><span class="size-1.5 animate-pulse rounded-full bg-current"></span>Sedang dikerjakan</x-ui.badge>
                                @else
                                    <x-ui.badge variant="secondary">Belum dikerjakan</x-ui.badge>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground">
                                @if ($sesi['departemen_terkait'])
                                    <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">apartment</span>{{ $sesi['departemen_terkait'] }}</span>
                                @endif
                                <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">date_range</span>{{ $tgl($sesi['tanggal_mulai']) }} – {{ $tgl($sesi['tanggal_selesai']) }}</span>
                                @if (! $dibuka)
                                    <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">schedule</span>Dibuka {{ $sisaMulai === 1 ? 'besok' : "dalam {$sisaMulai} hari" }}</span>
                                @elseif ($sisa <= 2)
                                    <span class="flex items-center gap-1 font-medium text-amber-700"><span class="material-symbols-outlined text-[14px]">timer</span>{{ $sisa === 0 ? 'Berakhir hari ini' : "Berakhir {$sisa} hari lagi" }}</span>
                                @else
                                    <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">timer</span>Sisa {{ $sisa }} hari</span>
                                @endif
                            </div>
                            @if ($sesi['daftar_alat_tes_ditugaskan'])
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($sesi['daftar_alat_tes_ditugaskan'] as $alat)
                                        <x-ui.badge variant="outline" class="font-mono">{{ $alat }}</x-ui.badge>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="sm:shrink-0">
                        @if (! $dibuka)
                            <x-ui.button variant="outline" disabled class="w-full sm:w-auto">
                                <span class="material-symbols-outlined">lock_clock</span>{{ $tgl($sesi['tanggal_mulai']) }}
                            </x-ui.button>
                        @else
                            <x-ui.button :href="$ruteTes($sesi)" class="w-full sm:w-auto">
                                <span class="material-symbols-outlined">play_arrow</span>{{ $berjalan ? 'Lanjutkan Tes' : 'Mulai Tes' }}
                            </x-ui.button>
                        @endif
                    </div>
                </div>
            </x-ui.card>
        @empty
            <x-ui.card>
                <x-ui.empty icon="task_alt" title="Tidak ada tes yang perlu dikerjakan"
                    description="{{ $total ? 'Semua tes yang ditugaskan sudah selesai.' : 'Tes akan muncul di sini setelah HR menjadwalkannya.' }}" />
            </x-ui.card>
        @endforelse
    </section>

    {{-- RIWAYAT --}}
    <section id="riwayat" class="scroll-mt-20 space-y-3">
        <h2 class="text-base font-semibold">Riwayat Tes</h2>

        <x-ui.card class="overflow-hidden">
            @forelse ($sesiRiwayat as $sesi)
                @php $tuntas = $sesi['status_pengerjaan'] === 'Selesai'; @endphp
                <div class="flex flex-col gap-3 border-border px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-5 [&:not(:first-child)]:border-t">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="material-symbols-outlined mt-0.5 text-[20px] {{ $tuntas ? 'text-emerald-600' : 'text-muted-foreground' }}">{{ $tuntas ? 'check_circle' : 'event_busy' }}</span>
                        <div class="min-w-0 space-y-1.5">
                            <p class="text-sm font-medium leading-tight">{{ $sesi['nama_sesi'] }}</p>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                                <span>{{ $tgl($sesi['tanggal_mulai']) }} – {{ $tgl($sesi['tanggal_selesai']) }}</span>
                                @if ($sesi['departemen_terkait'])<span>{{ $sesi['departemen_terkait'] }}</span>@endif
                                @foreach ($sesi['daftar_alat_tes_ditugaskan'] as $alat)
                                    <x-ui.badge variant="outline" class="px-1.5 font-mono text-[11px]">{{ $alat }}</x-ui.badge>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @if ($tuntas)
                        <x-ui.badge variant="success" class="ml-8 self-start sm:ml-0 sm:self-auto">Selesai</x-ui.badge>
                    @else
                        <x-ui.badge variant="outline" class="ml-8 self-start text-muted-foreground sm:ml-0 sm:self-auto" title="Periode sesi berakhir sebelum tes diselesaikan">Tidak selesai</x-ui.badge>
                    @endif
                </div>
            @empty
                <x-ui.empty icon="history" title="Belum ada riwayat tes" description="Tes yang sudah selesai atau periodenya berakhir akan tercatat di sini." />
            @endforelse
        </x-ui.card>
    </section>

</div>
@endsection
