@extends('layouts.peserta', ['judulHalaman' => 'Instruksi Pengerjaan Tes'])

@php
    $alat = collect($daftarAlatTesDenganDetail);
    $totalMenit = $alat->sum('durasi_menit');
    $adaTanpaBatas = $alat->contains(fn ($a) => ! $a['durasi_menit']);
    $navigasi = [
        'bebas' => ['undo', 'Boleh kembali ke :satuan sebelumnya'],
        'subtes' => ['undo', 'Boleh kembali ke :satuan sebelumnya dalam subtes yang sama'],
        'maju' => ['east', 'Tidak bisa kembali ke :satuan sebelumnya'],
    ];

    $aturan = array_filter([
        ['fullscreen', 'Tes berjalan dalam mode layar penuh. Keluar layar penuh, pindah tab, atau menutup halaman tercatat dan dilaporkan ke HR.'],
        $alat->contains('satuan_soal', 'soal') ? ['shuffle', 'Urutan soal diacak untuk setiap peserta.'] : null,
        ['save', 'Jawaban tersimpan setiap kali Anda berpindah soal, jadi tidak hilang bila halaman dimuat ulang.'],
        ['timer', 'Saat waktu habis, tes berpindah otomatis. Soal yang belum dijawab dianggap kosong.'],
        ['content_paste_off', 'Salin-tempel dan klik kanan dinonaktifkan selama tes.'],
        ['task_alt', 'Tes yang sudah selesai tidak bisa dibuka atau diubah lagi.'],
    ]);
@endphp

@section('content')
<div class="mx-auto max-w-4xl space-y-6" x-data="{
    setuju: false,
    // Masuk layar penuh di klik ini (satu-satunya saat browser mengizinkan), lalu halaman tes dimuat tanpa pindah dokumen
    mulai(e) {
        if (!this.setuju) return e.preventDefault();
        if (!document.documentElement.requestFullscreen) return; // browser tanpa Fullscreen API: navigasi biasa
        e.preventDefault();
        sessionStorage.setItem('tes_auto_enter', '1');
        sessionStorage.setItem('tes_fs_aktif', '1');
        document.documentElement.requestFullscreen().catch(() => {});
        const url = e.currentTarget.href;
        window.tukarHalamanTes(fetch(url, { credentials: 'same-origin' }), () => { window.location.href = url; });
    },
}">

    <div class="space-y-1">
        <h1 class="text-2xl font-semibold tracking-tight">{{ $nama_sesi }}</h1>
        <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground">
            <span>{{ count($daftarAlatTesDenganDetail) }} alat tes</span>
            @if ($totalMenit && ! $adaTanpaBatas)
                <span>· maks. {{ $totalMenit }} menit total</span>
            @endif
            @if ($departemen_terkait)
                <span>· {{ $departemen_terkait }}</span>
            @endif
        </p>
    </div>

    @if ($butuhTanggalLahir)
        <x-ui.alert variant="warning" icon="cake" title="Lengkapi tanggal lahir dulu">
            Tes IST memakai usia Anda untuk menghitung skor. Isi tanggal lahir di <a href="{{ route('profil.index') }}" class="font-medium underline underline-offset-2">Profil Saya</a> sebelum mulai.
        </x-ui.alert>
    @endif

    {{-- ALAT TES --}}
    <x-ui.card class="overflow-hidden">
        <div class="flex items-center gap-2 border-b border-border px-5 py-3">
            <span class="material-symbols-outlined text-[18px] text-brand-teal">quiz</span>
            <h2 class="text-sm font-semibold">Tes yang Akan Dikerjakan</h2>
        </div>
        @foreach ($daftarAlatTesDenganDetail as $i => $a)
            <div class="flex gap-4 px-5 py-4 {{ $i ? 'border-t border-border' : '' }}">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-green/10 text-sm font-semibold text-brand-green-deep">{{ $i + 1 }}</span>
                <div class="min-w-0 flex-1 space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge variant="outline" class="font-mono">{{ $a['kode_alat_tes'] }}</x-ui.badge>
                        <p class="text-sm font-semibold">{{ $a['nama_alat_tes'] }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-muted-foreground">
                        <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">format_list_numbered</span>
                            {{ $a['jumlah_soal'] }} {{ $a['satuan_soal'] }}@if ($a['jumlah_subtes']) dalam {{ $a['jumlah_subtes'] }} subtes @endif
                        </span>
                        <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">timer</span>
                            @if ($a['durasi_menit'])
                                Maks. {{ $a['durasi_menit'] }} menit{{ $a['jumlah_subtes'] ? ', waktu dihitung per subtes' : '' }}
                            @else
                                Tanpa batas waktu
                            @endif
                        </span>
                        @if ($a['detik_per_soal'])
                            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">avg_pace</span>{{ $a['detik_per_soal'] }} detik per {{ $a['satuan_soal'] }}</span>
                        @endif
                        @if ($a['format_dasar'])
                            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">category</span>{{ $a['format_dasar'] }}</span>
                        @endif
                    </div>
                    <p class="flex items-center gap-1 text-xs {{ $a['navigasi'] === 'maju' ? 'font-medium text-amber-700' : 'text-muted-foreground' }}">
                        <span class="material-symbols-outlined text-[14px]">{{ $navigasi[$a['navigasi']][0] }}</span>{{ str_replace(':satuan', $a['satuan_soal'], $navigasi[$a['navigasi']][1]) }}
                    </p>
                </div>
            </div>
        @endforeach
    </x-ui.card>

    {{-- PERATURAN --}}
    <x-ui.card class="overflow-hidden">
        <div class="flex items-center gap-2 border-b border-border px-5 py-3">
            <span class="material-symbols-outlined text-[18px] text-brand-teal">gavel</span>
            <h2 class="text-sm font-semibold">Peraturan</h2>
        </div>
        <ul class="grid grid-cols-1 gap-x-6 gap-y-3 p-5 sm:grid-cols-2">
            @foreach ($aturan as [$ikon, $teks])
                <li class="flex min-w-0 gap-3 text-sm">
                    <span class="material-symbols-outlined mt-0.5 text-[18px] text-muted-foreground">{{ $ikon }}</span>
                    <span class="leading-relaxed">{{ $teks }}</span>
                </li>
            @endforeach
        </ul>
        <div class="flex flex-col gap-4 border-t border-border bg-muted/40 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <label class="flex cursor-pointer items-start gap-3 text-sm">
                <x-ui.checkbox x-model="setuju" class="mt-0.5" />
                Saya sudah membaca dan memahami peraturan di atas.
            </label>
            <div class="flex flex-col-reverse gap-2 sm:flex-row">
                <x-ui.button variant="outline" :href="route('peserta.dashboard')">Kembali</x-ui.button>
                <a href="{{ route('peserta.tes.kerjakan', $sesiId) }}" @click="mulai($event)"
                   :aria-disabled="!setuju" :tabindex="setuju ? 0 : -1"
                   :class="!setuju && 'pointer-events-none opacity-50'"
                   class="inline-flex h-9 items-center justify-center gap-2 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground shadow-xs transition-all hover:bg-primary/90 focus-visible:ring-[3px] focus-visible:ring-ring/50 outline-none">
                    <span class="material-symbols-outlined text-[18px]">fullscreen</span>Mulai Mengerjakan
                </a>
            </div>
        </div>
    </x-ui.card>

</div>
@include('peserta._tukar_halaman_tes')
@endsection
