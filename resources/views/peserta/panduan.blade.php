@extends('layouts.peserta', ['judulHalaman' => 'Panduan Tes'])

@php
    $alur = [
        ['dashboard', 'Pilih sesi', 'Buka sesi di Dashboard lalu tekan Mulai Tes.'],
        ['fact_check', 'Baca instruksi', 'Periksa daftar tes, durasi, dan aturan sesi.'],
        ['menu_book', 'Ikuti contoh', 'Setiap jenis tes punya panduan dan contoh soal sendiri.'],
        ['edit_note', 'Kerjakan', 'Jawab soal sampai semua tes dalam sesi selesai.'],
    ];

    $aturan = [
        ['fullscreen', 'Wajib layar penuh', 'Tes berjalan dalam mode layar penuh. Keluar dari layar penuh akan tercatat.'],
        ['tab_close', 'Tetap di halaman tes', 'Pindah tab, menutup, atau me-refresh halaman tercatat dan dapat dilihat HR.'],
        ['timer', 'Ada batas waktu', 'Saat waktu habis, soal yang belum dijawab dianggap kosong.'],
        ['person', 'Kerjakan mandiri', 'Jawab sendiri dengan jujur, tanpa bantuan orang lain.'],
        ['wifi', 'Koneksi stabil', 'Putus koneksi selama tes juga tercatat. Pastikan internet lancar.'],
        ['computer', 'Pakai laptop/desktop', 'Tampilan tes tidak dirancang untuk layar ponsel.'],
        ['event_busy', 'Perhatikan tenggat', 'Sesi yang periodenya sudah berakhir tidak bisa dibuka lagi.'],
    ];

    $tips = [
        'Cari ruangan tenang dan pastikan tidak akan terganggu sampai selesai.',
        'Baca contoh soal di setiap tes sampai paham sebelum mulai.',
        'Pada tes kepribadian tidak ada jawaban benar atau salah, jawab sesuai diri Anda.',
    ];
@endphp

@section('content')
<div class="mx-auto max-w-4xl space-y-6">

    <div class="space-y-1">
        <h1 class="text-2xl font-semibold tracking-tight">Panduan Tes</h1>
        <p class="text-sm text-muted-foreground">Baca sebelum memulai sesi tes agar pengerjaan berjalan lancar.</p>
    </div>

    {{-- ALUR --}}
    <x-ui.card class="overflow-hidden">
        <div class="flex items-center gap-2 border-b border-border px-5 py-3">
            <span class="material-symbols-outlined text-[18px] text-brand-teal">route</span>
            <h2 class="text-sm font-semibold">Alur Pengerjaan</h2>
        </div>
        <ol class="grid grid-cols-1 gap-px bg-border sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($alur as $i => [$ikon, $judul, $teks])
                <li class="flex gap-3 bg-card px-5 py-4 lg:flex-col">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-green/10 text-brand-green-deep">
                        <span class="material-symbols-outlined text-[20px]">{{ $ikon }}</span>
                    </span>
                    <div class="min-w-0 space-y-0.5">
                        <p class="text-xs font-medium text-muted-foreground">Langkah {{ $i + 1 }}</p>
                        <p class="text-sm font-semibold">{{ $judul }}</p>
                        <p class="text-xs leading-relaxed text-muted-foreground">{{ $teks }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </x-ui.card>

    {{-- ATURAN --}}
    <x-ui.card class="overflow-hidden">
        <div class="flex items-center gap-2 border-b border-border px-5 py-3">
            <span class="material-symbols-outlined text-[18px] text-brand-teal">gavel</span>
            <h2 class="text-sm font-semibold">Aturan Selama Tes</h2>
        </div>
        <ul class="grid grid-cols-1 gap-x-6 gap-y-4 p-5 sm:grid-cols-2">
            @foreach ($aturan as [$ikon, $judul, $teks])
                <li class="flex min-w-0 gap-3">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                        <span class="material-symbols-outlined text-[18px]">{{ $ikon }}</span>
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-medium">{{ $judul }}</p>
                        <p class="text-xs leading-relaxed text-muted-foreground">{{ $teks }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </x-ui.card>

    {{-- JENIS TES --}}
    <x-ui.card class="overflow-hidden">
        <div class="flex items-center gap-2 border-b border-border px-5 py-3">
            <span class="material-symbols-outlined text-[18px] text-brand-teal">quiz</span>
            <h2 class="text-sm font-semibold">Jenis Tes</h2>
            <span class="hidden text-sm text-muted-foreground sm:inline">· Tes yang mungkin ditugaskan kepada Anda</span>
        </div>
        @forelse ($alatTes as $alat)
            <div class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-start sm:justify-between sm:gap-6 [&:not(:nth-child(2))]:border-t border-border">
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge variant="outline" class="font-mono">{{ $alat->kode_alat_tes }}</x-ui.badge>
                        <p class="text-sm font-semibold">{{ $alat->nama_alat_tes }}</p>
                    </div>
                    @if ($alat->deskripsi)
                        <p class="text-xs leading-relaxed text-muted-foreground">{{ $alat->deskripsi }}</p>
                    @endif
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground">
                    @if ($alat->durasi_menit)
                        <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">timer</span>maks. {{ $alat->durasi_menit }} menit</span>
                    @endif
                    @if ($alat->jumlah_soal)
                        <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">format_list_numbered</span>{{ $alat->jumlah_soal }} {{ $alat->satuan_soal }}</span>
                    @endif
                    @if ($alat->format_dasar)
                        <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">category</span>{{ $alat->format_dasar }}</span>
                    @endif
                </div>
            </div>
        @empty
            <x-ui.empty icon="quiz" title="Belum ada jenis tes aktif" />
        @endforelse
    </x-ui.card>

    {{-- TIPS + BANTUAN --}}
    <div class="grid grid-cols-1 items-start gap-4 md:grid-cols-2">
        <x-ui.alert variant="success" icon="lightbulb" title="Tips sebelum mulai">
            @foreach ($tips as $t)<span class="block">• {{ $t }}</span>@endforeach
        </x-ui.alert>
        <x-ui.alert icon="support_agent" title="Butuh bantuan?">
            Hubungi tim HR jika ada kendala teknis atau pertanyaan seputar sesi tes Anda.
        </x-ui.alert>
    </div>

</div>
@endsection
