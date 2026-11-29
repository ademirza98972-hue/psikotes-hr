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
    $statusVarian = ['Selesai' => 'success', 'Sedang Mengerjakan' => 'info', 'Belum Mengerjakan' => 'netral'][$hasilTes['status_pengerjaan']] ?? 'warning';
    $rekomendasi = old('rekomendasi_hr', $hasilTes['rekomendasi_hr']);
@endphp

<div class="mx-auto max-w-7xl space-y-5" x-data="{ tab: 'ringkasan' }">

    <a href="{{ route('admin.hasil-tes.index', ['sesi' => $sesi->id]) }}" class="inline-flex items-center gap-1 text-sm text-muted-foreground transition-colors hover:text-foreground">
        <span class="material-symbols-outlined text-[18px]">arrow_back</span>Kembali ke {{ $sesi->nama_sesi }}
    </a>

    {{-- PROFIL PESERTA --}}
    <x-ui.card>
        <div class="flex flex-wrap items-center gap-4 p-6">
            <x-ui.avatar :name="$hasilTes['nama_peserta']" :src="$user->foto_profil ? asset('storage/' . $user->foto_profil) : null" size="size-14" class="text-lg" />
            <div class="min-w-0 flex-[1_1_16rem] space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-[22px] font-semibold leading-tight tracking-tight">{{ $hasilTes['nama_peserta'] }}</h1>
                    <x-ui.badge :variant="$statusVarian">{{ $hasilTes['status_pengerjaan'] }}</x-ui.badge>
                    <x-ui.badge variant="netral">{{ $hasilTes['jenis_peserta'] }}</x-ui.badge>
                    @if ($rekomendasi && isset(daftar_rekomendasi()[$rekomendasi]))
                        <x-ui.badge :variant="daftar_rekomendasi()[$rekomendasi][1]">{{ daftar_rekomendasi()[$rekomendasi][0] }}</x-ui.badge>
                    @endif
                </div>
                <p class="text-sm text-muted-foreground">{{ $hasilTes['jenis_peserta'] === 'Kandidat' ? 'Melamar' : 'Posisi' }} {{ $hasilTes['posisi'] }} · {{ $hasilTes['departemen'] }}</p>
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
        <dl class="grid grid-cols-[repeat(auto-fit,minmax(10rem,1fr))] gap-4 border-t border-border px-6 py-4 text-sm">
            <div><dt class="text-xs text-muted-foreground">Sesi tes</dt><dd class="mt-0.5 font-medium">{{ $sesi->nama_sesi }}</dd></div>
            <div><dt class="text-xs text-muted-foreground">Tanggal tes</dt><dd class="mt-0.5 font-medium">{{ $tgl($hasilTes['tanggal_pengerjaan']) }}</dd></div>
            <div><dt class="text-xs text-muted-foreground">Usia saat tes</dt><dd class="mt-0.5 font-medium">{{ $hasilTes['usia'] !== null ? $hasilTes['usia'] . ' tahun' : '–' }}</dd></div>
            <div><dt class="text-xs text-muted-foreground">Pendidikan</dt><dd class="mt-0.5 font-medium">{{ $hasilTes['pendidikan'] ?? '–' }}</dd></div>
            <div>
                <dt class="text-xs text-muted-foreground">Integritas tes</dt>
                <dd class="mt-0.5 font-medium {{ $logMencurigakan->isEmpty() ? 'text-status-baik' : 'text-status-perhatian' }}">
                    {{ $logMencurigakan->isEmpty() ? 'Tidak ada peringatan' : $logMencurigakan->count() . ' kejadian tercatat' }}
                </dd>
            </div>
        </dl>
    </x-ui.card>

    @if ($logMencurigakan->isNotEmpty())
        <x-ui.alert variant="warning" icon="warning" title="Peserta sempat meninggalkan halaman tes">
            Tercatat {{ $logMencurigakan->count() }} kejadian selama pengerjaan. Pertimbangkan saat menafsirkan hasil; rinciannya ada di panel Integritas tes.
        </x-ui.alert>
    @endif

    {{-- TAB BAGIAN LAPORAN --}}
    <div role="tablist" aria-label="Bagian laporan" class="flex flex-wrap gap-1 border-b border-border">
        <button type="button" role="tab" :aria-selected="tab === 'ringkasan'" @click="tab = 'ringkasan'"
                class="-mb-px h-10 cursor-pointer border-b-2 px-3.5 text-sm transition-colors"
                :class="tab === 'ringkasan' ? 'border-primary font-semibold text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground'">Ringkasan</button>
        @foreach ($alatList as $i => $alat)
            <button type="button" role="tab" :aria-selected="tab === {{ $i }}" @click="tab = {{ $i }}"
                    class="-mb-px h-10 cursor-pointer border-b-2 px-3.5 text-sm transition-colors"
                    :class="tab === {{ $i }} ? 'border-primary font-semibold text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground'">
                {{ nama_bagian_laporan($alat) }}
            </button>
        @endforeach
    </div>

    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_21rem]">

        {{-- ISI LAPORAN --}}
        <div class="min-w-0 space-y-5">

            {{-- RINGKASAN --}}
            <div x-show="tab === 'ringkasan'" class="space-y-5">
                <x-ui.card>
                    <x-ui.card-header class="pt-6" title="Ringkasan Evaluasi" description="Disusun otomatis dari hasil tes. Kesimpulan akhir ditetapkan psikolog / HR." />
                    <div class="p-6">
                        @if (empty($hasilTes['ringkasan']))
                            <p class="text-sm text-muted-foreground">Belum ada hasil yang dapat diringkas.</p>
                        @else
                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach ($hasilTes['ringkasan'] as $r)
                                    @php $iAlat = $alatList->search(fn ($a) => nama_bagian_laporan($a) === $r['bagian']); @endphp
                                    <div class="flex flex-col gap-1.5 rounded-lg border border-border p-4">
                                        <span class="text-xs font-semibold text-muted-foreground">{{ $r['bagian'] }}</span>
                                        <span class="text-base font-semibold leading-snug">{{ $r['sorotan'] }}</span>
                                        @if ($r['teks'])<p class="text-sm leading-relaxed text-zinc-600">{{ $r['teks'] }}</p>@endif
                                        @if ($iAlat !== false)
                                            <button type="button" @click="tab = {{ $iAlat }}" class="mt-auto w-fit cursor-pointer pt-1 text-sm font-medium text-status-baik hover:underline">Lihat rincian</button>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </x-ui.card>

                {{-- PSIKOGRAM (hanya bila ada aspek yang dipetakan ke bidang laporan) --}}
                @if ($adaPsikogram)
                    <x-ui.card>
                        <x-ui.card-header class="pt-6" title="Psikogram" description="R Rendah · K Kurang · C Cukup · B Baik · BS Baik Sekali" />
                        <div class="grid gap-5 p-6">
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

                @if ($alatList->isEmpty())
                    <x-ui.card>
                        <x-ui.empty icon="hourglass_empty" title="Belum ada hasil" description="Peserta sudah selesai, tetapi hasilnya belum dihitung." />
                    </x-ui.card>
                @endif
            </div>

            {{-- RINCIAN PER BAGIAN --}}
            @foreach ($alatList as $i => $alat)
                @php $jenis = $jenisLaporan($alat); @endphp
                <x-ui.card x-show="tab === {{ $i }}" x-cloak>
                    <div class="flex flex-wrap items-start justify-between gap-2 px-6 pt-6">
                        <div>
                            <h2 class="text-[15px] font-semibold leading-tight">{{ nama_bagian_laporan($alat) }}</h2>
                            <p class="mt-1 text-xs text-muted-foreground">{{ $alat['nama_alat_tes'] }}@if (! empty($alat['kelompok_norma'])) · dibandingkan dengan kelompok {{ strtolower(nama_kelompok_norma($alat['kelompok_norma'])) }}@endif</p>
                        </div>
                    </div>
                    @if (! empty($alat['catatan_norma']))
                        {{-- Catatan internal untuk admin: tidak ikut laporan cetak/PDF --}}
                        <div class="px-6 pt-4"><x-ui.alert variant="warning" icon="info" title="Perlu dilengkapi">{{ $alat['catatan_norma'] }}</x-ui.alert></div>
                    @endif
                    @if (empty($alat['skor_ringkas']))
                        <x-ui.empty icon="hourglass_empty" title="Belum ada hasil" description="Hasil bagian ini belum dihitung." />
                    @elseif ($jenis)
                        {{-- Partial laporan bersama detail/print/pdf: gaya inline seperti dokumen cetak --}}
                        <div class="overflow-x-auto px-6 py-5 text-[#1a1a1a]">
                            <div class="min-w-[36rem]">@include("admin.hasil-tes.partials.$jenis", ['alatTes' => $alat])</div>
                        </div>
                    @else
                        <x-ui.table class="mt-4 border-t border-border">
                            <thead><tr class="border-b border-border bg-muted/50">
                                <x-ui.th class="pl-6">Aspek</x-ui.th><x-ui.th class="text-right">Skor</x-ui.th><x-ui.th class="pr-6">Kategori</x-ui.th>
                            </tr></thead>
                            <tbody>
                                @foreach ($alat['skor_ringkas'] as $skor)
                                    <tr class="border-b border-border last:border-0">
                                        <x-ui.td class="pl-6">{{ trim(explode(' - ', $skor['dimensi'])[1] ?? $skor['dimensi']) }}</x-ui.td>
                                        <x-ui.td class="text-right tabular-nums">{{ $skor['skor_skala'] }}</x-ui.td>
                                        <x-ui.td class="pr-6">{{ $skor['kategori'] }}</x-ui.td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </x-ui.table>
                    @endif
                </x-ui.card>
            @endforeach
        </div>

        {{-- PANEL SAMPING --}}
        <aside class="grid gap-5 lg:sticky lg:top-4">
            <x-ui.card>
                <x-ui.card-header class="pt-6" title="Kesimpulan & Rekomendasi" description="Tampil di laporan cetak dan PDF." />
                @if (! auth()->user()->hasIzin('hasil_tes.review'))
                    {{-- Tanpa izin review (mis. HR Viewer): hanya melihat kesimpulan yang diisi Admin HR --}}
                    <div class="grid gap-3 p-6 pt-2 text-sm">
                        @if ($rekomendasi && isset(daftar_rekomendasi()[$rekomendasi]))
                            @php [$labelRek, $varianRek] = daftar_rekomendasi()[$rekomendasi]; @endphp
                            <x-ui.badge :variant="$varianRek" class="w-fit">{{ $labelRek }}</x-ui.badge>
                        @endif
                        <p class="whitespace-pre-line {{ $hasilTes['catatan_hr'] ? '' : 'text-muted-foreground' }}">{{ $hasilTes['catatan_hr'] ?: ($rekomendasi ? 'Tanpa catatan.' : 'Belum diisi oleh Admin HR.') }}</p>
                    </div>
                @else
                <form method="POST" action="{{ route('admin.hasil-tes.simpanCatatan', [$sesi->id, $pesertaId]) }}" class="grid gap-4 p-6">
                    @csrf
                    <fieldset class="grid gap-2">
                        <legend class="mb-2 text-sm font-medium">Rekomendasi</legend>
                        @foreach (daftar_rekomendasi() as $nilai => [$label, $varian])
                            <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-border px-3 transition-colors hover:bg-muted/60 has-checked:border-primary has-checked:bg-status-baik-bg">
                                <input type="radio" name="rekomendasi_hr" value="{{ $nilai }}" @checked($rekomendasi === $nilai) class="size-4 accent-primary">
                                <span class="text-sm font-medium">{{ $label }}</span>
                            </label>
                        @endforeach
                        @error('rekomendasi_hr')<p class="text-sm text-destructive">{{ $message }}</p>@enderror
                    </fieldset>
                    <x-ui.field label="Catatan" for="catatan" error="catatan_hr">
                        <x-ui.textarea id="catatan" name="catatan_hr" rows="5" maxlength="5000" placeholder="Tulis kesimpulan dan kecocokan dengan posisi">{{ old('catatan_hr', $hasilTes['catatan_hr']) }}</x-ui.textarea>
                    </x-ui.field>
                    <x-ui.button type="submit" class="w-full"><span class="material-symbols-outlined">save</span>Simpan kesimpulan</x-ui.button>
                </form>
                @endif
            </x-ui.card>

            @if ($logMencurigakan->isNotEmpty())
                <x-ui.card>
                    <x-ui.card-header class="pt-6" title="Integritas tes" description="Kejadian yang tercatat selama pengerjaan." />
                    <ol class="mt-4 max-h-72 divide-y divide-border overflow-y-auto border-t border-border text-sm">
                        @foreach ($logMencurigakan as $log)
                            <li class="flex items-center justify-between gap-3 px-6 py-2.5">
                                <span>{{ $labelKejadian[$log->tipe_kejadian] ?? $log->tipe_kejadian }}</span>
                                <span class="font-mono text-xs tabular-nums text-muted-foreground">{{ $log->created_at->format('H:i:s') }}</span>
                            </li>
                        @endforeach
                    </ol>
                </x-ui.card>
            @endif

            <x-ui.card>
                <dl class="grid grid-cols-[6.5rem_minmax(0,1fr)] gap-x-3 gap-y-2 p-6 text-sm">
                    <dt class="text-muted-foreground">No. peserta</dt><dd class="font-medium">{{ $hasilTes['no_peserta'] }}</dd>
                    <dt class="text-muted-foreground">Tujuan tes</dt><dd class="font-medium">{{ $hasilTes['tujuan_tes'] }}</dd>
                </dl>
            </x-ui.card>
        </aside>
    </div>
</div>
@endsection
