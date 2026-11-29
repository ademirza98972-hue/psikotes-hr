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

    // Tes yang paling perlu dibuka: yang sedang berjalan, lalu tenggat terdekat
    $berikutnya = $bisaDikerjakan->firstWhere('status_pengerjaan', 'Sedang Berjalan') ?? $bisaDikerjakan->first();
    $ruteTes = fn ($s) => $s['status_pengerjaan'] === 'Sedang Berjalan'
        ? route('peserta.tes.kerjakan', $s['id'])
        : route('peserta.tes.instruksi', $s['id']);
@endphp

@section('content')
<div class="mx-auto max-w-5xl space-y-6">

    {{-- KEPALA HALAMAN --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="max-w-2xl space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">{{ $sapaan }}, {{ $pengguna->name }}</h1>
            <p class="text-sm text-muted-foreground">
                {{ $tanggalHariIni }} ·
                @if ($total === 0)
                    Belum ada tes yang ditugaskan kepada Anda. Tes akan muncul di sini setelah HR menjadwalkannya.
                @elseif ($bisaDikerjakan->isEmpty())
                    Tidak ada tes yang perlu dikerjakan sekarang.
                    @if ($sesiAktif->isNotEmpty()) {{ $sesiAktif->count() }} sesi akan dibuka sesuai jadwal. @endif
                @else
                    Ada <span class="font-medium text-foreground">{{ $bisaDikerjakan->count() }} sesi tes</span> yang bisa Anda kerjakan sekarang{{ $mendesak ? ',' : '.' }}
                    @if ($mendesak)<span class="font-medium text-status-perhatian">{{ $mendesak }} di antaranya berakhir dalam 2 hari.</span>@endif
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-ui.button variant="outline" :href="route('peserta.panduan')"><span class="material-symbols-outlined">menu_book</span>Panduan Tes</x-ui.button>
            @if ($berikutnya)
                <x-ui.button :href="$ruteTes($berikutnya)">
                    <span class="material-symbols-outlined">play_arrow</span>{{ $berikutnya['status_pengerjaan'] === 'Sedang Berjalan' ? 'Lanjutkan Tes' : 'Mulai Tes' }}
                </x-ui.button>
            @endif
        </div>
    </div>

    @if ($total > 0)
        <x-ui.card class="flex flex-wrap items-center gap-4 p-5">
            <div class="min-w-0 flex-1 space-y-2">
                <div class="flex items-center justify-between text-sm">
                    <span class="font-medium">Progres tes Anda</span>
                    <span class="tabular-nums text-muted-foreground">{{ $selesai }} dari {{ $total }} sesi selesai</span>
                </div>
                <x-ui.progress :value="$persen" />
            </div>
            <span class="text-2xl font-semibold tabular-nums">{{ $persen }}%</span>
        </x-ui.card>
    @endif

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
                                        <x-ui.badge variant="outline">{{ label_alat_tes($alat) }}</x-ui.badge>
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
                                    <x-ui.badge variant="outline" class="px-1.5 text-[11px]">{{ label_alat_tes($alat) }}</x-ui.badge>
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
