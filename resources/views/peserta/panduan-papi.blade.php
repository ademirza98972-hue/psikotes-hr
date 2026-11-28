@extends('layouts.peserta', ['judulHalaman' => 'Panduan PAPI Kostick', 'modeFokus' => true])

@php
    $jumlah = $info['jumlah_soal'] ?? 0;
    $menit = $info['durasi_menit'] ?? null;
    $perSoal = $info['detik_per_soal'] ?? null;
    $bisaKembali = ($info['navigasi'] ?? 'bebas') === 'bebas';

    $aturan = array_filter([
        ['work', 'Fokus pada perilaku saat bekerja', 'Bayangkan diri Anda di tempat kerja, bukan di kehidupan sehari-hari secara umum.'],
        ['bolt', 'Jawab jujur dan spontan', 'Pilih yang paling sesuai kebiasaan kerja Anda, bukan yang terlihat paling baik.'],
        $perSoal
            ? ['avg_pace', "{$perSoal} detik per soal", 'Bila waktu soal habis, soal berikutnya terbuka otomatis dan soal itu dianggap kosong.']
            : null,
        $bisaKembali
            ? ['undo', 'Boleh kembali', 'Gunakan tombol Sebelumnya atau daftar nomor soal untuk meninjau jawaban.']
            : ['east', 'Hanya maju', 'Soal tidak bisa diulang atau dilompati. Pilih jawaban lalu tekan Selanjutnya.'],
        $perSoal
            ? ['checklist', 'Pilih sebelum menekan Selanjutnya', 'Tombol Selanjutnya baru bisa dipakai setelah salah satu pernyataan dipilih.']
            : ['checklist', 'Semua soal wajib dijawab', "Tes baru bisa diselesaikan setelah {$jumlah} soal terjawab."],
        $menit
            ? ['timer', "Paling lama {$menit} menit", 'Saat waktu habis tes berakhir otomatis, soal yang belum dijawab dianggap kosong.']
            : ['timer_off', 'Tanpa batas waktu', 'Kerjakan dengan tenang, tetapi tetap spontan.'],
    ]);
@endphp

@section('content')
<div class="mx-auto max-w-2xl space-y-5 pb-8">

    <div class="space-y-2">
        <x-ui.badge variant="outline" class="font-mono">PAP · Kepribadian Kerja</x-ui.badge>
        <h1 class="text-2xl font-semibold tracking-tight">PAPI Kostick</h1>
        <p class="text-sm text-muted-foreground">Perception and Preference Inventory</p>
        <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted-foreground">
            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">format_list_numbered</span>{{ $jumlah }} soal</span>
            @if ($perSoal)
                <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">avg_pace</span>{{ $perSoal }} detik per soal</span>
            @endif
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
                Setiap soal berisi <strong>dua pernyataan</strong> tentang perilaku atau preferensi saat bekerja. Pilih <strong>satu</strong> yang paling menggambarkan diri Anda, walaupun keduanya terasa cocok atau sama-sama kurang cocok.
            </p>
            <x-ui.alert icon="lightbulb" title="Tidak ada jawaban benar atau salah">
                Jawab berdasarkan cara Anda benar-benar bekerja, bukan bagaimana Anda ingin terlihat.
            </x-ui.alert>
        </div>
    </x-ui.card>

    {{-- CONTOH --}}
    @include('peserta._contoh_pilih_pernyataan', [
        'petunjuk' => 'Pilih satu pernyataan yang paling menggambarkan diri Anda saat bekerja.',
        'pernyataan' => ['Saya senang memimpin dan mengarahkan rekan kerja.', 'Saya lebih suka bekerja mengikuti arahan yang sudah ditetapkan.'],
        'setelahPilih' => $perSoal
            ? 'Begitu caranya. Di tes sebenarnya, tekan Selanjutnya sebelum waktu soal habis.'
            : 'Begitu caranya. Di tes sebenarnya, jawaban tersimpan saat Anda pindah soal.',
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

    <form method="POST" action="{{ route('peserta.tes.panduan-papi-mulai', $sesiId) }}" data-panduan-form class="space-y-2">
        @csrf
        <x-ui.button type="submit" size="lg" class="w-full">
            <span class="material-symbols-outlined">play_arrow</span>Mulai PAPI Kostick
        </x-ui.button>
        <p class="text-center text-xs text-muted-foreground">Tes berjalan dalam layar penuh. Waktu soal pertama langsung berjalan setelah tombol ini ditekan.</p>
    </form>

</div>
@include('peserta._monitor_tes')
@endsection
