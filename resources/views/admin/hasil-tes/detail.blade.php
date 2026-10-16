@extends('layouts.admin', ['judulHalaman' => 'Laporan Hasil Tes'])

@section('content')
@php
    $tgl = fn ($d) => $d ? \Carbon\Carbon::parse($d)->locale('id')->translatedFormat('j F Y') : '–';
    $pesertaId = $hasilTes['peserta_id'];
    $bidangList = ['Intelektual' => 'A', 'Sikap Kerja' => 'B', 'Kepribadian' => 'C', 'Potensi Kerja' => 'D', 'Sensitif' => 'E'];
    $adaPsikogram = collect($psikogram)->only(array_keys($bidangList))->filter()->isNotEmpty();
    $labelKejadian = ['keluar_fullscreen' => 'Keluar layar penuh', 'pindah_tab' => 'Pindah tab', 'halaman_ditutup' => 'Halaman ditutup / dimuat ulang'];
    $alatList = collect($hasilTes['hasil_alat_tes']);
    $jenisLaporan = fn ($a) => match (true) {
        str_contains(strtoupper($a['nama_alat_tes']), 'EPPS') => 'epps',
        $a['format_dasar'] === 'Grid' && ! empty($a['grid_ringkasan']) => 'kraepelin',
        str_contains(strtoupper($a['nama_alat_tes']), 'PAPIKOSTIK') => 'papi',
        str_contains(strtoupper($a['nama_alat_tes']), 'IST') => 'ist',
        default => null,
    };
@endphp

<div class="mx-auto max-w-7xl space-y-6">

    {{-- KEPALA --}}
    <div class="space-y-4">
        <a href="{{ route('admin.hasil-tes.index', ['sesi' => $sesi->id]) }}" class="inline-flex items-center gap-1 text-sm text-muted-foreground transition-colors hover:text-foreground">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>{{ $sesi->nama_sesi }}
        </a>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="flex min-w-0 items-start gap-4">
                <x-ui.avatar :name="$hasilTes['nama_peserta']" :src="$user->foto_profil ? asset('storage/' . $user->foto_profil) : null" size="size-12" class="text-base" />
                <div class="min-w-0 space-y-1">
                    <h1 class="text-2xl font-semibold tracking-tight">{{ $hasilTes['nama_peserta'] }}</h1>
                    <p class="text-sm text-muted-foreground">{{ $hasilTes['jenis_peserta'] }} · {{ $hasilTes['posisi'] }} · dikerjakan {{ $tgl($hasilTes['tanggal_pengerjaan']) }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="outline" :href="route('admin.hasil-tes.print', [$sesi->id, $pesertaId])" target="_blank">
                    <span class="material-symbols-outlined">print</span>Cetak
                </x-ui.button>
                <x-ui.button :href="route('admin.hasil-tes.exportPdf', [$sesi->id, $pesertaId])">
                    <span class="material-symbols-outlined">download</span>Unduh PDF
                </x-ui.button>
            </div>
        </div>
    </div>

    @if ($logMencurigakan->isNotEmpty())
        <x-ui.alert variant="warning" icon="warning" title="{{ $logMencurigakan->count() }} kejadian mencurigakan saat tes">
            Peserta meninggalkan halaman tes selama pengerjaan. Pertimbangkan saat menafsirkan hasil; rinciannya ada di panel Integritas tes.
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">

        {{-- LAPORAN --}}
        <div class="min-w-0 space-y-6">

            {{-- RINGKASAN --}}
            <x-ui.card>
                <x-ui.card-header class="py-5" title="Ringkasan evaluasi" description="Disusun otomatis dari skor tes. Kesimpulan akhir ditetapkan psikolog / HR." />
                <div class="border-t border-border px-6 py-5">
                    @if (empty($hasilTes['ringkasan']))
                        <p class="text-sm text-muted-foreground">Belum ada skor yang dapat diringkas.</p>
                    @else
                        <ul class="grid gap-3 text-sm leading-relaxed">
                            @foreach ($hasilTes['ringkasan'] as $kalimat)
                                @php [$kepala, $isi] = array_pad(explode(': ', $kalimat, 2), 2, ''); @endphp
                                <li class="flex gap-3">
                                    <span class="mt-0.5 h-fit shrink-0 rounded-md bg-muted px-1.5 py-0.5 font-mono text-xs font-semibold">{{ $kepala }}</span>
                                    <span>{{ $isi }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </x-ui.card>

            {{-- PSIKOGRAM (hanya bila ada aspek yang dipetakan ke bidang laporan) --}}
            @if ($adaPsikogram)
                <x-ui.card>
                    <x-ui.card-header class="py-5" title="Psikogram" description="R Rendah · K Kurang · C Cukup · B Baik · BS Baik Sekali" />
                    <div class="grid gap-5 border-t border-border px-6 py-5">
                        @foreach ($bidangList as $bidang => $huruf)
                            @continue(empty($psikogram[$bidang]))
                            <div class="grid gap-2">
                                <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">{{ $huruf }}. Bidang {{ $bidang }}</p>
                                @if ($bidang === 'Sensitif' && ! $bisaLihatSensitif)
                                    <x-ui.alert icon="lock">Aspek ini bersumber dari tes sensitif dan hanya dapat dilihat oleh psikolog terverifikasi.</x-ui.alert>
                                @else
                                    <x-ui.table class="rounded-lg border border-border">
                                        <thead><tr class="border-b border-border bg-muted/50">
                                            <x-ui.th>Aspek</x-ui.th>
                                            @if ($bidang === 'Sensitif')
                                                <x-ui.th class="text-center">Skor T</x-ui.th><x-ui.th>Interpretasi</x-ui.th>
                                            @else
                                                @foreach (['R', 'K', 'C', 'B', 'BS'] as $k)<x-ui.th class="w-12 text-center">{{ $k }}</x-ui.th>@endforeach
                                            @endif
                                        </tr></thead>
                                        <tbody>
                                            @foreach ($psikogram[$bidang] as $aspek)
                                                <tr class="border-b border-border last:border-0">
                                                    <x-ui.td class="whitespace-normal">
                                                        <p class="font-medium">{{ $aspek['nama_dimensi'] }}</p>
                                                        @if ($aspek['deskripsi_aspek'])<p class="text-xs text-muted-foreground">{{ $aspek['deskripsi_aspek'] }}</p>@endif
                                                    </x-ui.td>
                                                    @if ($bidang === 'Sensitif')
                                                        <x-ui.td class="text-center tabular-nums">{{ $aspek['skor_t'] ?? '–' }}</x-ui.td><x-ui.td>{{ $aspek['kategori_hasil'] }}</x-ui.td>
                                                    @else
                                                        @foreach (['R', 'K', 'C', 'B', 'BS'] as $k)
                                                            <x-ui.td class="text-center">
                                                                @if ($aspek['kategori_hasil'] === $k)
                                                                    <span class="inline-flex size-6 items-center justify-center rounded-full bg-primary text-xs font-semibold text-primary-foreground">{{ $k }}</span>
                                                                @else
                                                                    <span class="text-muted-foreground/40">·</span>
                                                                @endif
                                                            </x-ui.td>
                                                        @endforeach
                                                    @endif
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </x-ui.table>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif

            {{-- HASIL PER ALAT TES --}}
            @forelse ($alatList as $i => $alat)
                @php $jenis = $jenisLaporan($alat); @endphp
                <x-ui.card id="alat-{{ $i }}" class="scroll-mt-4">
                    <div class="flex items-center gap-3 px-6 py-5">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-ink font-mono text-xs font-semibold text-white">{{ $alat['kode'] }}</span>
                        <div class="min-w-0">
                            <h2 class="font-semibold leading-tight">{{ $alat['nama_alat_tes'] }}</h2>
                            <p class="text-xs text-muted-foreground">{{ $alat['format_dasar'] }}@if (! empty($alat['kelompok_norma'])) · norma {{ str_replace('_', ' ', strtolower($alat['kelompok_norma'])) }}@endif</p>
                        </div>
                    </div>
                    @if (empty($alat['skor_ringkas']))
                        <x-ui.empty icon="hourglass_empty" title="Belum ada skor" description="Skor alat tes ini belum dihitung." class="border-t border-border" />
                    @elseif ($jenis)
                        {{-- Partial laporan bersama detail/print/pdf: gaya inline seperti dokumen cetak --}}
                        <div class="overflow-x-auto border-t border-border px-6 py-5 text-[#1a1a1a]">
                            <div class="min-w-[36rem]">@include("admin.hasil-tes.partials.$jenis", ['alatTes' => $alat])</div>
                        </div>
                    @else
                        <x-ui.table class="border-t border-border">
                            <thead><tr class="border-b border-border bg-muted/50">
                                <x-ui.th class="pl-6">Dimensi</x-ui.th><x-ui.th class="text-right">Skor mentah</x-ui.th><x-ui.th class="text-right">Skor akhir</x-ui.th><x-ui.th class="pr-6">Kategori</x-ui.th>
                            </tr></thead>
                            <tbody>
                                @foreach ($alat['skor_ringkas'] as $skor)
                                    <tr class="border-b border-border last:border-0">
                                        <x-ui.td class="pl-6">{{ $skor['dimensi'] }}</x-ui.td>
                                        <x-ui.td class="text-right tabular-nums">{{ $skor['skor_mentah'] }}</x-ui.td>
                                        <x-ui.td class="text-right tabular-nums">{{ $skor['skor_skala'] }}</x-ui.td>
                                        <x-ui.td class="pr-6">{{ $skor['kategori'] }}</x-ui.td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </x-ui.table>
                    @endif
                </x-ui.card>
            @empty
                <x-ui.card>
                    <x-ui.empty icon="hourglass_empty" title="Belum ada skor" description="Peserta sudah selesai, tetapi skornya belum dihitung." />
                </x-ui.card>
            @endforelse
        </div>

        {{-- PANEL SAMPING --}}
        <aside class="grid gap-6 lg:sticky lg:top-4">
            <x-ui.card>
                <x-ui.card-header class="py-5" title="Identitas" />
                <dl class="grid grid-cols-[7rem_minmax(0,1fr)] gap-x-3 gap-y-2.5 border-t border-border px-6 py-5 text-sm">
                    @foreach ([
                        'No. peserta' => $hasilTes['no_peserta'], 'Jenis' => $hasilTes['jenis_peserta'], 'Departemen' => $hasilTes['departemen'],
                        'Posisi' => $hasilTes['posisi'], 'Tujuan tes' => $hasilTes['tujuan_tes'], 'Sesi' => $sesi->nama_sesi,
                    ] as $label => $nilai)
                        <dt class="text-muted-foreground">{{ $label }}</dt><dd class="font-medium">{{ $nilai }}</dd>
                    @endforeach
                </dl>
                @if ($alatList->count() > 1)
                    <nav class="flex flex-wrap gap-1.5 border-t border-border px-6 py-4" aria-label="Lompat ke alat tes">
                        @foreach ($alatList as $i => $alat)
                            <a href="#alat-{{ $i }}" class="rounded-md border border-border px-2 py-1 font-mono text-xs font-semibold hover:bg-muted">{{ $alat['kode'] }}</a>
                        @endforeach
                    </nav>
                @endif
            </x-ui.card>

            <x-ui.card>
                <x-ui.card-header class="py-5" title="Kesimpulan & rekomendasi HR" description="Tampil di laporan cetak dan PDF." />
                <form method="POST" action="{{ route('admin.hasil-tes.simpanCatatan', [$sesi->id, $pesertaId]) }}" class="grid gap-3 border-t border-border px-6 py-5">
                    @csrf
                    <x-ui.field for="catatan" error="catatan_hr">
                        <x-ui.textarea id="catatan" name="catatan_hr" rows="6" maxlength="5000" placeholder="Tulis kesimpulan, kecocokan dengan posisi, dan rekomendasi">{{ old('catatan_hr', $hasilTes['catatan_hr']) }}</x-ui.textarea>
                    </x-ui.field>
                    <x-ui.button type="submit" class="w-full"><span class="material-symbols-outlined">save</span>Simpan catatan</x-ui.button>
                </form>
            </x-ui.card>

            @if ($logMencurigakan->isNotEmpty())
                <x-ui.card>
                    <x-ui.card-header class="py-5" title="Integritas tes" description="Kejadian yang tercatat selama pengerjaan." />
                    <ol class="max-h-72 divide-y divide-border overflow-y-auto border-t border-border text-sm">
                        @foreach ($logMencurigakan as $log)
                            <li class="flex items-center justify-between gap-3 px-6 py-2.5">
                                <span>{{ $labelKejadian[$log->tipe_kejadian] ?? $log->tipe_kejadian }}</span>
                                <span class="font-mono text-xs tabular-nums text-muted-foreground">{{ $log->created_at->format('H:i:s') }}</span>
                            </li>
                        @endforeach
                    </ol>
                </x-ui.card>
            @endif
        </aside>
    </div>
</div>
@endsection
