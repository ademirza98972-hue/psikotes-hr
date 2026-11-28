@extends('layouts.peserta', ['judulHalaman' => 'Panduan IST — Subtes ME', 'modeFokus' => true])

@php
    use App\Http\Controllers\PengerjaanTesController as Tes;

    $durasiHafalan = Tes::DURASI_HAFALAN_ME;
    $posisi = array_search('ME', $urutanSubtes, true);
    $labelJawab = intdiv($durasiDetik, 60) . ' menit' . ($durasiDetik % 60 ? ' ' . ($durasiDetik % 60) . ' detik' : '');
    $aturan = [
        ['visibility', 'Hafalkan ' . intdiv($durasiHafalan, 60) . ' menit', 'Daftar kata tampil selama ' . intdiv($durasiHafalan, 60) . ' menit, lalu disembunyikan otomatis. Tidak boleh mencatat.'],
        ['quiz', "{$jumlahSoal} soal dalam {$labelJawab}", 'Setiap soal menyebut huruf awal sebuah kata. Pilih kelompok tempat kata itu berada.'],
        ['visibility_off', 'Daftar tidak bisa dibuka lagi', 'Setelah hafalan berakhir, daftar kata tidak ditampilkan lagi sampai tes selesai.'],
        ['timer', 'Waktu habis = subtes berakhir', 'Soal yang belum dijawab saat waktu habis dianggap kosong.'],
    ];
@endphp

@section('content')
<div class="mx-auto max-w-2xl space-y-5 pb-8"
     x-data="{
        fase: 'panduan',
        sisa: {{ $durasiHafalan }},
        interval: null,
        kunci: 'hafalan_me_start_{{ $sesiId }}',
        init() {
            // Hafalan yang sudah berjalan (halaman dimuat ulang) langsung dilanjutkan
            const mulai = parseInt(sessionStorage.getItem(this.kunci) || '0', 10);
            if (mulai) this.jalankan(mulai);
        },
        mulaiHafalan() {
            const sekarang = Date.now();
            sessionStorage.setItem(this.kunci, sekarang);
            this.jalankan(sekarang);
        },
        jalankan(mulai) {
            this.fase = 'hafalan';
            const hitung = () => {
                this.sisa = Math.max(0, {{ $durasiHafalan }} - Math.floor((Date.now() - mulai) / 1000));
                if (this.sisa <= 0) this.selesai();
            };
            hitung();
            if (this.fase === 'hafalan') this.interval = setInterval(hitung, 250);
        },
        selesai() {
            if (this.fase === 'selesai') return;
            this.fase = 'selesai';
            clearInterval(this.interval);
            sessionStorage.removeItem(this.kunci);
            document.getElementById('form-lanjut').requestSubmit();
        },
        get waktu() { return Math.floor(this.sisa / 60) + ':' + String(this.sisa % 60).padStart(2, '0') },
     }">

    {{-- Urutan subtes --}}
    @if ($posisi !== false)
        <ol class="flex flex-wrap items-center gap-1.5" aria-label="Urutan subtes IST">
            @foreach ($urutanSubtes as $i => $kode)
                <li @class([
                    'flex h-7 min-w-10 items-center justify-center gap-1 rounded-md border px-2 font-mono text-xs font-semibold',
                    'border-primary bg-primary text-primary-foreground' => $i === $posisi,
                    'border-primary/30 bg-primary/10 text-primary' => $i < $posisi,
                    'border-border bg-card text-muted-foreground' => $i > $posisi,
                ])>
                    @if ($i < $posisi)<span class="material-symbols-outlined text-[14px]">check</span>@endif{{ $kode }}
                </li>
            @endforeach
        </ol>
    @endif

    <div class="space-y-2">
        <x-ui.badge variant="outline" class="font-mono">IST · Subtes {{ $posisi !== false ? ($posisi + 1) . ' dari ' . count($urutanSubtes) : 'ME' }}</x-ui.badge>
        <h1 class="text-2xl font-semibold tracking-tight">ME · Mengingat Kata</h1>
        <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted-foreground">
            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">visibility</span>Hafalan {{ intdiv($durasiHafalan, 60) }} menit</span>
            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">format_list_numbered</span>{{ $jumlahSoal }} soal</span>
            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">timer</span>Menjawab {{ $labelJawab }}</span>
        </p>
    </div>

    {{-- FASE 1: PANDUAN (waktu hafalan belum berjalan) --}}
    <template x-if="fase === 'panduan'">
        <div class="space-y-5">
            <x-ui.card class="overflow-hidden">
                <div class="flex items-center gap-2 border-b border-border px-5 py-3">
                    <span class="material-symbols-outlined text-[18px] text-brand-teal">psychology</span>
                    <h2 class="text-sm font-semibold">Cara Mengerjakan</h2>
                </div>
                <div class="space-y-4 p-5">
                    <p class="text-sm leading-relaxed">
                        Anda akan melihat <strong>25 kata dalam 5 kelompok</strong> (A–E). Hafalkan setiap kata beserta kelompoknya. Setelah daftar disembunyikan, setiap soal menyebut <strong>huruf awal</strong> sebuah kata, dan Anda memilih <strong>kelompok</strong> kata tersebut.
                    </p>
                    <div class="rounded-lg border border-border p-4">
                        <p class="mb-2 text-xs font-medium text-muted-foreground">Contoh</p>
                        <p class="text-sm font-medium">Kata yang mempunyai huruf permulaan Q adalah …</p>
                        <p class="mt-2 flex items-start gap-2 text-sm text-muted-foreground">
                            <span class="material-symbols-outlined mt-0.5 text-[16px]">info</span>
                            <span>Kata berawalan Q di daftar adalah <strong>QUINTET</strong>, yang termasuk kelompok <strong>D · Kesenian</strong>. Maka jawabannya D.</span>
                        </p>
                    </div>
                    <x-ui.alert icon="lightbulb" title="Tips">Kaitkan setiap kata dengan kelompoknya, misalnya membayangkan cerita singkat.</x-ui.alert>
                </div>
            </x-ui.card>

            <x-ui.card class="overflow-hidden">
                <div class="flex items-center gap-2 border-b border-border px-5 py-3">
                    <span class="material-symbols-outlined text-[18px] text-brand-teal">rule</span>
                    <h2 class="text-sm font-semibold">Aturan Subtes ME</h2>
                </div>
                <ul class="divide-y divide-border">
                    @foreach ($aturan as [$ikon, $judul, $teks])
                        <li class="flex gap-3 px-5 py-3.5">
                            <span class="material-symbols-outlined mt-0.5 text-[18px] text-muted-foreground">{{ $ikon }}</span>
                            <div class="min-w-0">
                                <p class="text-sm font-medium">{{ $judul }}</p>
                                <p class="text-xs leading-relaxed text-muted-foreground">{{ $teks }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>

            <div class="space-y-2">
                <x-ui.button size="lg" class="w-full" @click="mulaiHafalan()">
                    <span class="material-symbols-outlined">visibility</span>Tampilkan Daftar Kata
                </x-ui.button>
                <p class="text-center text-xs text-muted-foreground">Waktu hafalan {{ intdiv($durasiHafalan, 60) }} menit mulai berjalan setelah tombol ini ditekan.</p>
            </div>
        </div>
    </template>

    {{-- FASE 2: HAFALAN --}}
    <template x-if="fase !== 'panduan'">
        <div class="space-y-4">
            <div class="sticky top-0 z-20 flex items-center justify-between gap-4 rounded-xl border bg-card px-4 py-3 shadow-sm transition-colors sm:px-5"
                 :class="sisa <= 30 ? 'border-red-200 bg-red-50 text-red-700' : 'border-border'">
                <div>
                    <p class="text-sm font-semibold">Hafalkan kata-kata ini</p>
                    <p class="text-xs opacity-70">Daftar disembunyikan dan soal dimulai saat waktu habis.</p>
                </div>
                <div class="text-right leading-none">
                    <p class="text-[10px] font-medium uppercase tracking-wider opacity-70">Sisa waktu</p>
                    <p class="mt-1 font-mono text-2xl font-semibold tabular-nums" x-text="waktu">{{ intdiv($durasiHafalan, 60) }}:00</p>
                </div>
            </div>

            <x-ui.card class="select-none overflow-hidden">
                <div class="divide-y divide-border">
                    @foreach (Tes::HAFALAN_ME as $huruf => [$kelompok, $kata])
                        <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center">
                            <div class="flex w-36 shrink-0 items-center gap-2">
                                <span class="flex size-8 items-center justify-center rounded-lg bg-primary text-sm font-bold text-primary-foreground">{{ $huruf }}</span>
                                <span class="text-sm font-semibold">{{ ucfirst(strtolower($kelompok)) }}</span>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($kata as $k)
                                    <span class="rounded-md border border-border bg-muted/40 px-2.5 py-1 font-mono text-sm font-semibold tracking-wide">{{ $k }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <p class="text-center text-xs text-muted-foreground" x-show="fase === 'selesai'">Memuat soal…</p>
        </div>
    </template>

    {{-- Dikirim otomatis saat waktu hafalan habis (lewat body-swap, tetap layar penuh) --}}
    <form id="form-lanjut" method="POST" action="{{ route('peserta.tes.hafalan-me-selesai', $sesiId) }}" hidden data-panduan-form>
        @csrf
    </form>
</div>
@include('peserta._monitor_tes')
@endsection
