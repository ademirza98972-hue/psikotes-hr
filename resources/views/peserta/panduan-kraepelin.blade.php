@extends('layouts.peserta', ['judulHalaman' => 'Panduan Kraepelin', 'modeFokus' => true])

@php
    $kolom = $info['jumlah_soal'] ?? 0;
    $menit = $info['durasi_menit'] ?? null;
    $perKolom = $info['detik_per_soal'] ?? null;

    $aturan = array_filter([
        ['arrow_upward', 'Dari bawah ke atas', 'Mulai dari pasangan angka paling bawah, naik satu per satu.'],
        ['looks_one', 'Tulis angka satuan saja', 'Hasil 14 ditulis 4, hasil 10 ditulis 0.'],
        $perKolom
            ? ['timer', "{$perKolom} detik per kolom", 'Saat waktu habis, kolom berganti otomatis walaupun belum selesai. Lanjutkan saja di kolom baru.']
            : ['east', 'Kolom berganti setelah selesai', 'Kolom berikutnya muncul setelah semua pasangan di kolom ini dijawab.'],
        $perKolom
            ? ['backspace', 'Jawaban tidak bisa dihapus', 'Tombol hapus dinonaktifkan karena waktu per kolom berjalan. Ketik dengan teliti.']
            : ['backspace', 'Bisa menghapus', 'Tekan ⌫ atau Backspace untuk memperbaiki jawaban terakhir.'],
        ['speed', 'Cepat dan teliti', 'Jumlah jawaban dan ketepatannya sama-sama dinilai. Jangan berhenti terlalu lama di satu pasangan.'],
        ['keyboard', 'Pakai keyboard atau tombol layar', 'Angka 0–9 di keyboard (termasuk numpad) atau tombol angka di layar.'],
    ]);
@endphp

@section('content')
<div class="mx-auto max-w-2xl space-y-5 pb-8">

    <div class="space-y-2">
        <x-ui.badge variant="outline" class="font-mono">KRP · Kecepatan &amp; Ketelitian</x-ui.badge>
        <h1 class="text-2xl font-semibold tracking-tight">Tes Penjumlahan Kraepelin</h1>
        <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted-foreground">
            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">view_column</span>{{ $kolom }} kolom</span>
            @if ($jumlahPenjumlahan)
                <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">add</span>{{ $jumlahPenjumlahan }} penjumlahan per kolom</span>
            @endif
            @if ($perKolom)
                <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">avg_pace</span>{{ $perKolom }} detik per kolom</span>
            @endif
            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">timer</span>{{ $menit ? "Maks. {$menit} menit" : 'Tanpa batas waktu' }}</span>
        </p>
    </div>

    {{-- CARA --}}
    <x-ui.card class="overflow-hidden">
        <div class="flex items-center gap-2 border-b border-border px-5 py-3">
            <span class="material-symbols-outlined text-[18px] text-brand-teal">help</span>
            <h2 class="text-sm font-semibold">Cara Mengerjakan</h2>
        </div>
        <div class="space-y-4 p-5">
            <p class="text-sm leading-relaxed">
                Setiap kolom berisi deretan angka 0–9. Jumlahkan <strong>dua angka yang bersebelahan</strong>, mulai dari <strong>paling bawah</strong>, lalu ketik <strong>angka satuannya saja</strong>. Pasangan yang sedang dikerjakan ditandai kuning.
            </p>
            <x-ui.alert icon="lightbulb" title="Contoh: 7 + 8 = 15">
                Ketik 5, bukan 15. Satu pasangan selalu dijawab dengan satu angka.
            </x-ui.alert>
        </div>
    </x-ui.card>

    {{-- LATIHAN --}}
    @php $latihan = [4, 6, 8, 3, 5]; @endphp
    <x-ui.card class="overflow-hidden" x-data="{
        angka: {{ Js::from($latihan) }},
        jawab: [],
        get selesai() { return this.jawab.length >= this.angka.length - 1 },
        benar(i) { return (this.angka[i] + this.angka[i + 1]) % 10 },
        ketik(d) { if (!this.selesai) this.jawab.push(d) },
        aktif(i) { return !this.selesai && (i === this.jawab.length || i === this.jawab.length + 1) },
    }" @keydown.window="if (/^[0-9]$/.test($event.key)) ketik(parseInt($event.key))">
        <div class="flex items-center justify-between gap-2 border-b border-border px-5 py-3">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px] text-brand-teal">touch_app</span>
                <h2 class="text-sm font-semibold">Coba Latihan</h2>
            </div>
            <x-ui.button variant="ghost" size="sm" @click="jawab = []" x-show="jawab.length" x-cloak>
                <span class="material-symbols-outlined">restart_alt</span>Ulangi
            </x-ui.button>
        </div>
        <div class="flex flex-col items-center gap-6 p-5 sm:flex-row sm:items-center sm:justify-center sm:gap-10">
            {{-- kolom: atas = angka terakhir --}}
            <div class="flex flex-col-reverse">
                <template x-for="(a, i) in angka" :key="i">
                    <div class="relative">
                        <div class="flex size-11 items-center justify-center rounded-lg border-2 text-lg font-bold tabular-nums transition-colors"
                             :class="aktif(i) ? 'border-amber-400 bg-amber-100 text-amber-900' : (i < jawab.length ? 'border-border bg-muted/50 text-muted-foreground' : 'border-border bg-card')"
                             x-text="a"></div>
                        {{-- jawaban pasangan i (antara angka i dan i+1) --}}
                        <template x-if="i < angka.length - 1">
                            <span class="absolute -top-3 left-full ml-2 flex h-6 min-w-6 items-center justify-center rounded-md px-1 text-sm font-bold tabular-nums"
                                  :class="i < jawab.length ? (jawab[i] === benar(i) ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700') : (i === jawab.length && !selesai ? 'border-2 border-dashed border-amber-400 text-amber-600' : 'text-transparent')"
                                  x-text="i < jawab.length ? jawab[i] : '?'"></span>
                        </template>
                        <div class="h-1.5" x-show="i > 0"></div>
                    </div>
                </template>
            </div>
            <div class="w-full max-w-56 space-y-3">
                <p class="min-h-10 text-center text-sm" x-show="!selesai">
                    <span x-text="angka[jawab.length]"></span> + <span x-text="angka[jawab.length + 1]"></span> = ?
                    <span class="block text-xs text-muted-foreground">ketik angka satuannya</span>
                </p>
                <p class="min-h-10 text-center text-sm font-medium" x-show="selesai" x-cloak
                   :class="jawab.every((j, i) => j === benar(i)) ? 'text-emerald-700' : 'text-amber-700'"
                   x-text="jawab.every((j, i) => j === benar(i)) ? 'Semua benar. Begitu caranya.' : 'Ada yang keliru (merah). Coba ulangi.'"></p>
                <div class="grid grid-cols-5 gap-1.5">
                    @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9, 0] as $d)
                        <button type="button" @click="ketik({{ $d }})" :disabled="selesai"
                                class="h-10 rounded-md border border-border bg-background text-base font-semibold tabular-nums shadow-xs transition-colors hover:bg-accent disabled:opacity-40">{{ $d }}</button>
                    @endforeach
                </div>
            </div>
        </div>
    </x-ui.card>

    {{-- ATURAN --}}
    <x-ui.card class="overflow-hidden">
        <div class="flex items-center gap-2 border-b border-border px-5 py-3">
            <span class="material-symbols-outlined text-[18px] text-brand-teal">rule</span>
            <h2 class="text-sm font-semibold">Yang Perlu Diperhatikan</h2>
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

    <form method="POST" action="{{ route('peserta.tes.panduan-kraepelin-mulai', $sesiId) }}" data-panduan-form class="space-y-2">
        @csrf
        <x-ui.button type="submit" size="lg" class="w-full">
            <span class="material-symbols-outlined">play_arrow</span>Mulai Kraepelin
        </x-ui.button>
        <p class="text-center text-xs text-muted-foreground">Tes berjalan dalam layar penuh. Waktu kolom pertama langsung berjalan setelah tombol ini ditekan.</p>
    </form>

</div>
@include('peserta._monitor_tes')
@endsection
