@extends('layouts.peserta', ['judulHalaman' => 'Panduan EPPS', 'modeFokus' => true])

@php
    $jumlah = $info['jumlah_soal'] ?? 0;
    $menit = $info['durasi_menit'] ?? null;
    $perSoal = $info['detik_per_soal'] ?? null;
    $bisaKembali = ($info['navigasi'] ?? 'bebas') === 'bebas';

    $aturan = array_filter([
        ['bolt', 'Jawab jujur dan spontan', 'Pilihan pertama yang terlintas biasanya paling mewakili diri Anda.'],
        ['compare_arrows', 'Pasangan bisa terasa mirip', 'Ada pasangan yang sama-sama cocok atau sama-sama tidak cocok. Tetap pilih yang paling mendekati.'],
        $bisaKembali
            ? ['undo', 'Boleh kembali', 'Gunakan tombol Sebelumnya atau daftar nomor soal untuk meninjau jawaban.']
            : ['east', 'Tidak bisa kembali', 'Setelah pindah, soal sebelumnya tidak bisa dibuka lagi.'],
        ['checklist', 'Semua soal wajib dijawab', "Tes baru bisa diselesaikan setelah {$jumlah} soal terjawab."],
        $menit
            ? ['timer', "Batas waktu {$menit} menit", 'Saat waktu habis tes berakhir otomatis, soal yang belum dijawab dianggap kosong.']
            : ['timer_off', 'Tanpa batas waktu', 'Kerjakan dengan tenang, tetapi tetap spontan.'],
        $perSoal ? ['avg_pace', "{$perSoal} detik per soal", 'Bila waktu soal habis, soal berikutnya terbuka otomatis.'] : null,
    ]);
@endphp

@section('content')
<div class="mx-auto max-w-2xl space-y-5 pb-8">

    <div class="space-y-2">
        <x-ui.badge variant="outline" class="font-mono">EPPS · Kepribadian</x-ui.badge>
        <h1 class="text-2xl font-semibold tracking-tight">Edwards Personal Preference Schedule</h1>
        <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted-foreground">
            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">format_list_numbered</span>{{ $jumlah }} soal</span>
            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">timer</span>{{ $menit ? "Maks. {$menit} menit" : 'Tanpa batas waktu' }}</span>
            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">compare_arrows</span>Pilih 1 dari 2 pernyataan</span>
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
                Setiap soal berisi <strong>dua pernyataan</strong>. Pilih <strong>satu</strong> yang paling menggambarkan diri Anda saat ini, walaupun keduanya terasa cocok atau sama-sama kurang cocok.
            </p>
            <x-ui.alert icon="lightbulb" title="Tidak ada jawaban benar atau salah">
                Jawab sesuai diri Anda yang sebenarnya, bukan yang Anda anggap ideal atau yang diharapkan perusahaan.
            </x-ui.alert>
        </div>
    </x-ui.card>

    {{-- CONTOH --}}
    @include('peserta._contoh_pilih_pernyataan', [
        'petunjuk' => 'Pilih satu pernyataan yang paling menggambarkan diri Anda.',
        'pernyataan' => ['Saya suka mengerjakan tugas sampai tuntas dengan sebaik-baiknya.', 'Saya suka berkenalan dan berteman dengan banyak orang.'],
        'setelahPilih' => 'Begitu caranya. Di tes sebenarnya, jawaban tersimpan saat Anda pindah soal.',
    ])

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

    <form method="POST" action="{{ route('peserta.tes.panduan-epps-mulai', $sesiId) }}" data-panduan-form class="space-y-2">
        @csrf
        <x-ui.button type="submit" size="lg" class="w-full">
            <span class="material-symbols-outlined">play_arrow</span>Mulai EPPS
        </x-ui.button>
        <p class="text-center text-xs text-muted-foreground">Tes berjalan dalam layar penuh dan waktu mulai dihitung setelah tombol ini ditekan.</p>
    </form>

</div>
@include('peserta._monitor_tes')
@endsection
