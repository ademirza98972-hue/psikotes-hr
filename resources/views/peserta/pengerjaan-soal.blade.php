@extends('layouts.peserta', ['judulHalaman' => 'Pengerjaan Soal', 'modeFokus' => true])

@php
    $grupAlat = collect($daftar_nomor_soal)->groupBy('kode_alat_tes');
    $soalAlatIni = $grupAlat[$kode_alat_tes] ?? collect();
    // IST: subtes dikerjakan terpisah dan tidak bisa saling pindah, jadi nomor, progres,
    // dan daftar soal hanya untuk subtes yang sedang berjalan
    if ($is_ist && ! empty($kode_subtes_timer)) {
        $soalAlatIni = $soalAlatIni
            ->filter(fn ($i) => \App\Http\Controllers\PengerjaanTesController::getKodeSubtesIst((int) $i['nomor_soal']) === $kode_subtes_timer)
            ->values();
        $grupAlat = collect([$kode_alat_tes => $soalAlatIni]);
    }
    $nomorTampil = ($soalAlatIni->search(fn ($i) => $i['is_current']) ?: 0) + 1;
    $totalTampil = $soalAlatIni->count() ?: $soal_total;
    $terjawab = $soalAlatIni->where('sudah_dijawab', true)->count();
    $totalIni = max($soalAlatIni->count(), 1);
    $soalIniTerjawab = (bool) ($soalAlatIni->firstWhere('is_current', true)['sudah_dijawab'] ?? false);
    $huruf = fn ($i) => chr(65 + $i);
    $pakaiPintasan = in_array($soal_data['tipe_format'], ['forced_choice', 'pilihan_ganda', 'multiple_choice', 'true_false']);
    $tombolUtama = 'inline-flex h-10 items-center justify-center gap-2 rounded-md bg-primary px-6 text-sm font-semibold text-primary-foreground shadow-xs transition-colors hover:bg-primary/90 focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50';
@endphp

@section('content')
<div class="mx-auto grid max-w-6xl grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_16.5rem]">

    {{-- KONTEN UTAMA: status + soal --}}
    <div class="min-w-0 space-y-4" id="soal-main"
         data-is-ist="{{ $is_ist ? '1' : '0' }}"
         data-kode-subtes="{{ $kode_subtes_timer ?? '' }}"
         data-timer-per-soal="{{ ($detik_per_soal ?? 0) ? '1' : '0' }}">

        {{-- STATUS: alat tes, sisa waktu, progres --}}
        <div class="sticky top-0 z-20 overflow-hidden rounded-xl border border-border bg-card shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 px-4 py-3 sm:px-5">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <x-ui.badge variant="outline" class="font-mono">{{ $kode_alat_tes }}</x-ui.badge>
                        <p class="truncate text-sm font-semibold">{{ $nama_alat_tes }}</p>
                    </div>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Alat tes {{ $alat_tes_index + 1 }} dari {{ $total_alat_tes }}
                        @if($is_ist && $kode_subtes_index)
                            · Subtes {{ $kode_subtes_timer }} ({{ $kode_subtes_index }} dari {{ $kode_subtes_total }})
                        @endif
                    </p>
                </div>

                @if($sisa_waktu_sesi_detik !== null)
                <div x-data="{
                    sisa: {{ $sisa_waktu_sesi_detik }},
                    get jam() { return String(Math.floor(this.sisa / 3600)).padStart(2, '0') },
                    get menit() { return String(Math.floor((this.sisa % 3600) / 60)).padStart(2, '0') },
                    get detik() { return String(this.sisa % 60).padStart(2, '0') },
                    init() {
                        var v = window._soalNavVersion || 0;
                        const interval = setInterval(() => {
                            if ((window._soalNavVersion || 0) !== v) { clearInterval(interval); return; }
                            if (this.sisa > 0) {
                                this.sisa--;
                            } else {
                                clearInterval(interval);
                                fetch('{{ route('peserta.tes.timeout-sesi', $sesiId) }}', {
                                    method: 'POST',
                                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                }).then(() => {
                                    window.location.href = '{{ route('peserta.tes.kerjakan', $sesiId) }}';
                                });
                            }
                        }, 1000);
                    }
                }" role="timer" aria-label="Sisa waktu"
                   class="flex items-center gap-2.5 rounded-lg border px-3 py-1.5 transition-colors"
                   :class="sisa <= 60 ? 'border-red-200 bg-red-50 text-red-700' : (sisa <= 300 ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-border bg-muted/50 text-foreground')">
                    <span class="material-symbols-outlined text-[20px]" :class="sisa <= 60 && 'animate-pulse'">timer</span>
                    <div class="leading-none">
                        <p class="text-[10px] font-medium uppercase tracking-wider opacity-70">Sisa waktu</p>
                        <p class="mt-1 font-mono text-lg font-semibold tabular-nums">
                            <span x-text="jam">--</span>:<span x-text="menit">--</span>:<span x-text="detik">--</span>
                        </p>
                    </div>
                </div>
                @endif

                {{-- Timer subtes IST --}}
                @if($is_ist && $sisa_waktu_detik !== null)
                <div x-data="{
                    sisa: {{ $sisa_waktu_detik }},
                    durasi: {{ $durasi_subtes }},
                    submitted: false,
                    get menit() { return String(Math.floor(this.sisa / 60)).padStart(2, '0') },
                    get detik() { return String(this.sisa % 60).padStart(2, '0') },
                    init() {
                        var v = window._soalNavVersion || 0;
                        const interval = setInterval(() => {
                            if ((window._soalNavVersion || 0) !== v) { clearInterval(interval); return; }
                            if (this.sisa > 0) {
                                this.sisa--;
                            } else {
                                clearInterval(interval);
                                if (!this.submitted) {
                                    this.submitted = true;
                                    if (window._soalSubmit) window._soalSubmit();
                                    else document.getElementById('form-jawaban').submit();
                                }
                            }
                        }, 1000);
                        this.$cleanup(() => clearInterval(interval));
                    }
                }" role="timer" aria-label="Sisa waktu subtes"
                   class="flex items-center gap-2.5 rounded-lg border px-3 py-1.5 transition-colors"
                   :class="sisa <= 30 ? 'border-red-200 bg-red-50 text-red-700' : (sisa <= 60 ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-border bg-muted/50 text-foreground')">
                    <span class="material-symbols-outlined text-[20px]" :class="sisa <= 30 && 'animate-pulse'">timer</span>
                    <div class="leading-none">
                        <p class="text-[10px] font-medium uppercase tracking-wider opacity-70">Waktu subtes {{ $kode_subtes_timer }}</p>
                        <p class="mt-1 font-mono text-lg font-semibold tabular-nums"><span x-text="menit">--</span>:<span x-text="detik">--</span></p>
                    </div>
                </div>
                @endif
            </div>

            {{-- Progres jawaban --}}
            <div class="flex items-center gap-3 border-t border-border px-4 py-2.5 sm:px-5">
                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-muted">
                    <div class="h-full rounded-full bg-primary transition-all duration-300" style="width: {{ $terjawab / $totalIni * 100 }}%"></div>
                </div>
                <p class="shrink-0 text-xs tabular-nums text-muted-foreground"><span class="font-semibold text-foreground">{{ $terjawab }}</span> / {{ $totalIni }} terjawab</p>
            </div>

            {{-- Timer per soal --}}
            @if(isset($detik_per_soal) && $detik_per_soal)
            <div x-data="{
                sisa: {{ $sisa_detik_per_soal ?? $detik_per_soal }},
                durasi: {{ $detik_per_soal }},
                submitted: false,
                get persen() { return (this.sisa / this.durasi) * 100 },
                init() {
                    var v = window._soalNavVersion || 0;
                    const interval = setInterval(() => {
                        if ((window._soalNavVersion || 0) !== v) { clearInterval(interval); return; }
                        if (this.sisa > 0) { this.sisa--; }
                        else {
                            clearInterval(interval);
                            if (!this.submitted) {
                                this.submitted = true;
                                document.getElementById('timer-expired-flag').value = '1';
                                if (window._soalSubmit) window._soalSubmit();
                                else document.getElementById('form-jawaban').submit();
                            }
                        }
                    }, 1000);
                    this.$cleanup(() => clearInterval(interval));
                }
            }" class="flex items-center gap-3 border-t border-border px-4 py-2.5 sm:px-5">
                <span class="text-xs font-medium text-muted-foreground">Waktu soal ini</span>
                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-muted">
                    <div class="h-full rounded-full transition-all duration-1000" :class="sisa <= 5 ? 'bg-red-500' : (sisa <= 10 ? 'bg-amber-400' : 'bg-primary')" :style="`width:${persen}%`"></div>
                </div>
                <span class="w-10 text-right font-mono text-sm font-semibold tabular-nums" :class="sisa <= 5 ? 'text-red-600' : (sisa <= 10 ? 'text-amber-700' : 'text-foreground')"><span x-text="sisa">{{ $sisa_detik_per_soal ?? $detik_per_soal }}</span>s</span>
            </div>
            @endif
        </div>

        {{-- SOAL --}}
        <form id="form-jawaban" action="{{ route('peserta.tes.jawab', $sesiId) }}" method="POST">
            @csrf
            <input type="hidden" name="timer_expired" id="timer-expired-flag" value="0">
            {{-- Diisi script saat pindah lewat daftar nomor / Sebelumnya: jawaban disimpan dulu, lalu soal tujuan dibuka --}}
            <input type="hidden" name="tujuan_step" id="tujuan-step" value="">
            <input type="hidden" name="soal_id" value="{{ $soal_data['id'] }}">
            <div class="overflow-hidden rounded-xl border border-border bg-card shadow-sm">
                <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-3 sm:px-7">
                    <p class="text-sm font-semibold">@if ($is_ist && ! empty($kode_subtes_timer))<span class="font-mono text-muted-foreground">{{ $kode_subtes_timer }}</span> · @endif Soal {{ $nomorTampil }} <span class="font-normal text-muted-foreground">dari {{ $totalTampil }}</span></p>
                    @if($soalIniTerjawab)
                        <x-ui.badge variant="success"><span class="material-symbols-outlined text-[14px]">check</span>Sudah dijawab</x-ui.badge>
                    @endif
                </div>

                <div class="select-none px-5 py-6 sm:px-7 sm:py-8">
                    {{-- Forced Choice Format --}}
                    @if($soal_data['tipe_format'] == 'forced_choice')
                        <p class="mb-5 text-base font-medium sm:text-lg">Pilih satu pernyataan yang paling menggambarkan diri Anda.</p>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            @foreach($soal_data['opsi'] as $opsi)
                                <label class="group relative flex cursor-pointer items-start gap-4 rounded-xl border-2 border-border bg-card p-5 transition-colors hover:border-primary/40 hover:bg-primary/[0.03] has-checked:border-primary has-checked:bg-primary/10 has-checked:shadow-sm has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50">
                                    <input type="radio" name="opsi_id" value="{{ $opsi['id'] }}" @checked($saved_answer == $opsi['id']) class="sr-only" />
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg border-2 border-border text-sm font-bold text-muted-foreground transition-colors group-has-checked:border-primary group-has-checked:bg-primary group-has-checked:text-primary-foreground">{{ $huruf($loop->index) }}</span>
                                    <span class="pr-6 pt-1 text-base leading-relaxed text-foreground">{{ $opsi['teks'] }}</span>
                                    <span class="material-symbols-outlined absolute right-3 top-3 text-[22px] text-primary opacity-0 transition-opacity group-has-checked:opacity-100">check_circle</span>
                                </label>
                            @endforeach
                        </div>

                    {{-- Pilihan Ganda --}}
                    @elseif(in_array($soal_data['tipe_format'], ['pilihan_ganda', 'multiple_choice', 'true_false']))
                        @php $teks_tampil = $soal_data['teks_soal'] ?? $soal_data['pernyataan'] ?? ''; @endphp
                        @if(!empty($teks_tampil))
                            <p class="mb-6 text-base font-medium leading-relaxed sm:text-lg">{{ $teks_tampil }}</p>
                        @endif
                        @php
                            // Opsi soal ME berupa huruf kelompok hafalan (A–E); tampilkan nama kelompoknya
                            $kelompokMe = ($kode_subtes_timer ?? null) === 'ME' ? \App\Http\Controllers\PengerjaanTesController::HAFALAN_ME : [];
                        @endphp
                        <div class="space-y-3">
                            @foreach($soal_data['opsi'] as $opsi)
                                @php
                                    // Opsi ME bisa berupa huruf kelompok ("D") atau nama kelompoknya ("kesenian", soal 172–176)
                                    $hurufOpsi = strtoupper(trim($opsi['teks']));
                                    $hurufOpsi = collect($kelompokMe)->search(fn ($k) => $k[0] === $hurufOpsi) ?: $hurufOpsi;
                                    $labelMe = $kelompokMe[$hurufOpsi][0] ?? null;
                                    $hurufTampil = $labelMe ? $hurufOpsi : $huruf($loop->index);
                                @endphp
                                <label class="group flex cursor-pointer items-center gap-4 rounded-xl border-2 border-border bg-card px-4 py-3 transition-colors hover:border-primary/40 hover:bg-primary/[0.03] has-checked:border-primary has-checked:bg-primary/10 has-checked:shadow-sm has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50">
                                    <input type="radio" name="opsi_id" value="{{ $opsi['id'] }}" data-pintasan="{{ $hurufTampil }}" @checked($saved_answer == $opsi['id']) class="sr-only" />
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg border-2 border-border text-sm font-bold text-muted-foreground transition-colors group-has-checked:border-primary group-has-checked:bg-primary group-has-checked:text-primary-foreground">{{ $hurufTampil }}</span>
                                    <span class="text-base text-foreground">{{ $labelMe ? ucfirst(strtolower($labelMe)) : $opsi['teks'] }}</span>
                                </label>
                            @endforeach
                        </div>

                    {{-- Isian Teks (GE) --}}
                    @elseif($soal_data['tipe_format'] === 'isian_teks')
                        <p class="mb-6 text-base font-medium leading-relaxed sm:text-lg">{{ $soal_data['teks_soal'] }}</p>
                        <x-ui.field label="Jawaban Anda" for="jawaban_teks">
                            <x-ui.input id="jawaban_teks" name="jawaban_teks" value="{{ $saved_answer_teks ?? '' }}" autocomplete="off"
                                        class="h-11 max-w-md text-base" placeholder="Ketik satu kata yang mencakup kedua kata di atas" />
                        </x-ui.field>

                    {{-- Isian Angka (RA, ZR) --}}
                    @elseif($soal_data['tipe_format'] === 'isian_angka')
                        <p class="mb-6 font-mono text-xl font-medium leading-relaxed tracking-widest">{{ $soal_data['teks_soal'] }}</p>
                        <x-ui.field label="Jawaban Anda" for="jawaban_teks">
                            <x-ui.input id="jawaban_teks" inputmode="numeric" pattern="[0-9]*" data-numeric name="jawaban_teks"
                                        value="{{ $saved_answer_teks ?? '' }}" autocomplete="off" class="h-11 w-48 font-mono text-lg" placeholder="0" />
                        </x-ui.field>

                    {{-- Pilihan Gambar (FA, WU) --}}
                    @elseif($soal_data['tipe_format'] === 'pilihan_gambar')
                        @if(!empty($soal_data['gambar_soal']))
                            <div class="mb-6 flex justify-center">
                                <img src="{{ asset('storage/' . $soal_data['gambar_soal']) }}" alt="Gambar soal"
                                     class="max-h-56 rounded-lg border border-border object-contain">
                            </div>
                        @else
                            <div class="mb-6 rounded-lg border border-dashed border-border bg-muted/40 px-4 py-8 text-center text-sm text-muted-foreground">
                                Gambar soal belum tersedia
                            </div>
                        @endif
                        <p class="mb-3 text-base font-medium leading-relaxed">{{ $soal_data['teks_soal'] ?: 'Pilih salah satu:' }}</p>
                        <div class="grid grid-cols-3 gap-2 sm:grid-cols-5">
                            @foreach($soal_data['opsi'] as $opsi)
                                <label class="group flex cursor-pointer flex-col items-center gap-2 rounded-xl border-2 border-border p-2 transition-colors hover:border-primary/40 has-checked:border-primary has-checked:bg-primary/10 has-checked:shadow-sm has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50">
                                    <input type="radio" name="opsi_id" value="{{ $opsi['id'] }}" @checked($saved_answer == $opsi['id']) class="sr-only">
                                    @if(!empty($opsi['gambar']))
                                        <img src="{{ asset('storage/' . $opsi['gambar']) }}" alt="Opsi {{ strtoupper(chr(96 + $opsi['urutan'])) }}" class="h-24 w-full rounded object-contain sm:h-28">
                                    @else
                                        <div class="flex h-24 w-full items-center justify-center text-xs text-muted-foreground sm:h-28">—</div>
                                    @endif
                                    <span class="text-xs font-bold text-muted-foreground group-has-checked:text-primary">{{ strtoupper(chr(96 + $opsi['urutan'])) }}</span>
                                </label>
                            @endforeach
                        </div>

                    {{-- Likert --}}
                    @elseif($soal_data['tipe_format'] == 'likert')
                        <p class="mb-6 text-base font-medium leading-relaxed sm:text-lg">{{ $soal_data['pernyataan'] ?? '' }}</p>
                        <div class="flex flex-wrap justify-center gap-2">
                            @foreach($soal_data['opsi'] as $opsi)
                                <label class="cursor-pointer rounded-lg border-2 border-border px-4 py-2 text-sm transition-colors hover:border-primary/40 has-checked:border-primary has-checked:bg-primary/5 has-checked:font-medium has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50">
                                    <input type="radio" name="opsi_id" value="{{ $opsi['id'] }}" @checked($saved_answer == $opsi['id']) class="sr-only" />
                                    {{ $opsi['teks'] }}
                                </label>
                            @endforeach
                        </div>

                    @else
                        <p class="text-sm text-muted-foreground">Format soal belum didukung.</p>
                    @endif
                </div>

                {{-- Navigasi bawah --}}
                <div class="flex items-center justify-between gap-3 border-t border-border bg-muted/40 px-5 py-4 sm:px-7">
                    @if(!$is_first_soal && !$detik_per_soal)
                        <a href="{{ route('peserta.tes.kerjakan', $sesiId) }}?prev=1" data-tujuan-step="{{ ($soalAlatIni->firstWhere('is_current', true)['step'] ?? 1) - 1 }}"
                           class="inline-flex h-10 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm font-medium shadow-xs transition-colors hover:bg-accent">
                            <span class="material-symbols-outlined text-[18px]">arrow_back</span>Sebelumnya
                        </a>
                    @else
                        <span></span>
                    @endif

                    @if($pakaiPintasan)
                        <p class="hidden text-xs text-muted-foreground md:block">
                            Pintasan: tekan huruf pilihan (<x-ui.kbd>A</x-ui.kbd>, <x-ui.kbd>B</x-ui.kbd>, …) untuk memilih
                        </p>
                    @endif
                    @if($is_last_soal_subtes ?? false)
                        @php
                        $subtesRange = [
                            'SE' => [1,20], 'WA' => [21,40], 'AN' => [41,60], 'GE' => [61,76],
                            'RA' => [77,96], 'ZR' => [97,116], 'FA' => [117,136], 'WU' => [137,156], 'ME' => [157,999],
                        ];
                        [$r0, $r1] = $subtesRange[$kode_subtes_timer ?? ''] ?? [0, 0];
                        $belumDijawabSubtes = collect($daftar_nomor_soal)
                            ->filter(fn($item) => $item['nomor_soal'] >= $r0 && $item['nomor_soal'] <= $r1 && !$item['sudah_dijawab'] && !$item['is_current'])
                            ->count();
                        @endphp
                        <div x-data="{ showModal: false }">
                            <button type="button"
                                    @click="showModal = true"
                                    class="{{ $tombolUtama }}">
                                Selesaikan Subtes {{ $kode_subtes_timer ?? '' }}<span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                            </button>

                            <div x-show="showModal"
                                 x-transition:enter="ease-out duration-200"
                                 x-transition:enter-start="opacity-0"
                                 x-transition:enter-end="opacity-100"
                                 x-transition:leave="ease-in duration-150"
                                 x-transition:leave-start="opacity-100"
                                 x-transition:leave-end="opacity-0"
                                 class="fixed inset-0 z-50 flex items-center justify-center bg-black/40"
                                 @click.self="showModal = false"
                                 style="display: none;">
                                <div x-transition:enter="ease-out duration-200"
                                     x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                     x-transition:leave="ease-in duration-150"
                                     x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                     x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                                     class="mx-4 w-full max-w-sm rounded-xl bg-card p-6 shadow-xl">
                                    <h3 class="text-base font-semibold text-foreground mb-2">
                                        Selesaikan Subtes {{ $kode_subtes_timer ?? '' }}?
                                    </h3>
                                    <p class="text-sm text-muted-foreground mb-1">
                                        Jawaban subtes ini tidak dapat diubah setelah diselesaikan.
                                    </p>
                                    @if($belumDijawabSubtes > 0)
                                    <p class="text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2 mt-2">
                                        Masih ada <strong>{{ $belumDijawabSubtes }}</strong> soal belum dijawab. Jawab semua soal di subtes ini sebelum dapat melanjutkan.
                                    </p>
                                    <div class="flex justify-end mt-6">
                                        <button type="button" @click="showModal = false"
                                                class="px-4 py-2 rounded-lg text-sm font-medium border border-border hover:bg-accent transition">
                                            Tutup
                                        </button>
                                    </div>
                                    @else
                                    <div class="flex gap-3 mt-6 justify-end">
                                        <button type="button" @click="showModal = false"
                                                class="px-4 py-2 rounded-lg text-sm font-medium border border-border hover:bg-accent transition">
                                            Batal
                                        </button>
                                        <button type="button" @click="if(window._soalSubmit) window._soalSubmit(); else document.getElementById('form-jawaban').submit();"
                                                class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90">
                                            Ya, Selesaikan
                                        </button>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @elseif($is_last_soal)
                        @php
                        $belumDijawabTotal = collect($daftar_nomor_soal)->filter(fn($s) => !$s['sudah_dijawab'])->count();
                        $currentSoalSudah  = (bool)(collect($daftar_nomor_soal)->firstWhere('is_current', true)['sudah_dijawab'] ?? false);
                        @endphp
                        <div x-data="{
                            selesai() {
                                var eff = {{ $belumDijawabTotal }};
                                @if(!$currentSoalSudah)
                                var dom = document.querySelectorAll('input[type=radio]:checked').length > 0 ||
                                    Array.from(document.querySelectorAll('input[name=jawaban_teks]')).some(function(t){ return t.value.trim(); });
                                if (dom) eff = Math.max(0, eff - 1);
                                @endif
                                @if($detik_per_soal)
                                var adaJawabanSelesai = document.querySelector('#form-jawaban input[name=opsi_id]:checked') ||
                                    Array.from(document.querySelectorAll('#form-jawaban input[name=jawaban_teks], #form-jawaban textarea[name=jawaban_teks]'))
                                        .some(function(t){ return t.value.trim() !== ''; });
                                if (!adaJawabanSelesai) {
                                    var flag = document.getElementById('timer-expired-flag');
                                    if (flag) flag.value = '1';
                                }
                                @else
                                if (eff > 0) {
                                    Swal.fire({
                                        icon: 'warning',
                                        title: 'Soal Belum Lengkap',
                                        text: 'Masih ada ' + eff + ' soal yang belum dijawab. Jawab semua soal sebelum dapat menyelesaikan tes.',
                                        confirmButtonText: 'Oke, Lanjut Mengerjakan',
                                        confirmButtonColor: '#00843D',
                                    });
                                    return;
                                }
                                @endif
                                if (window._soalSubmit) window._soalSubmit();
                                else document.getElementById('form-jawaban').submit();
                            }
                        }">
                            <button type="button"
                                    @click="selesai()"
                                    class="{{ $tombolUtama }}">
                                <span class="material-symbols-outlined text-[18px]">flag</span>Selesai
                            </button>
                        </div>
                    @else
                        <button type="submit"
                                class="{{ $tombolUtama }}">
                            Selanjutnya<span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                        </button>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- PANEL NOMOR SOAL --}}
    <aside id="nav-sidebar" class="lg:sticky lg:top-0">
        <div class="overflow-hidden rounded-xl border border-border bg-card shadow-sm">
            <div class="border-b border-border px-4 py-3">
                <p class="text-sm font-semibold">Daftar Soal</p>
                <p class="mt-0.5 text-xs text-muted-foreground">{{ $terjawab }} terjawab · {{ $totalIni - $terjawab }} belum</p>
                @if ($detik_per_soal)
                    <p class="mt-2 flex items-start gap-1.5 text-xs text-muted-foreground"><span class="material-symbols-outlined text-[14px]">info</span>Soal berjalan berurutan. Nomor hanya penanda.</p>
                @endif
            </div>
            <div class="relative max-h-[45vh] space-y-3 overflow-y-auto p-3 lg:max-h-[calc(100vh-14rem)]">
                @foreach($grupAlat as $kode => $soalGrup)
                    <div>
                        @if($grupAlat->count() > 1)
                            <p class="mb-1.5 font-mono text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">{{ $kode }}</p>
                        @endif
                        <div class="grid grid-cols-5 gap-1.5">
                            @foreach($soalGrup as $item)
                                @php
                                    $gaya = $item['is_current']
                                        ? 'border-primary bg-background text-primary ring-2 ring-primary/30'
                                        : ($item['sudah_dijawab']
                                            ? 'border-primary bg-primary text-primary-foreground'
                                            : 'border-border bg-background text-muted-foreground')
                                        . ($detik_per_soal || $item['is_current'] ? '' : ' hover:border-primary/60 hover:text-foreground');
                                @endphp
                                @if ($detik_per_soal)
                                    {{-- Timer per soal: soal berjalan berurutan, nomor hanya penanda --}}
                                    <span @if($item['is_current']) data-current aria-current="step" @endif
                                          class="flex h-9 items-center justify-center rounded-md border text-xs font-semibold tabular-nums {{ $gaya }}">{{ $loop->iteration }}</span>
                                @else
                                <a href="{{ route('peserta.tes.kerjakan', $sesiId) }}?step={{ $item['step'] }}"
                                   data-nomor="{{ $item['nomor_soal'] }}" data-tujuan-step="{{ $item['step'] }}" @if($item['is_current']) data-current aria-current="step" @endif
                                   title="Soal {{ $loop->iteration }}{{ $item['sudah_dijawab'] ? ' (sudah dijawab)' : '' }}"
                                   class="flex h-9 items-center justify-center rounded-md border text-xs font-semibold tabular-nums transition-colors {{ $gaya }}">
                                    {{ $loop->iteration }}
                                </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="flex flex-wrap gap-x-3 gap-y-1.5 border-t border-border px-4 py-3 text-[11px] text-muted-foreground">
                <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm border border-primary ring-2 ring-primary/30"></span>Sekarang</span>
                <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm bg-primary"></span>Terjawab</span>
                <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm border border-border"></span>Belum</span>
            </div>
        </div>
    </aside>
</div>

@vite(['resources/js/app.js'])
<script>
    // Proteksi anti-copy-paste
    document.addEventListener('contextmenu', e => e.preventDefault());
    document.addEventListener('copy', e => e.preventDefault());
    document.addEventListener('cut', e => e.preventDefault());
    document.addEventListener('paste', e => e.preventDefault());
    document.addEventListener('selectstart', e => e.preventDefault());

    document.addEventListener('keydown', e => {
        const isCtrl = e.ctrlKey || e.metaKey;
        if (isCtrl && ['c','x','v','a','u'].includes(e.key.toLowerCase())) {
            e.preventDefault();
        }
    });
</script>
<script>
    document.addEventListener('keydown', e => {
        if (!e.target.matches('[data-numeric]')) return;
        if (!/[0-9]/.test(e.key) && !['Backspace','Delete','ArrowLeft','ArrowRight','Tab'].includes(e.key)) {
            e.preventDefault();
        }
    });
    document.addEventListener('input', e => {
        if (!e.target.matches('[data-numeric]')) return;
        e.target.value = e.target.value.replace(/[^0-9]/g, '');
    });
</script>
@include('peserta._monitor_tes')
<script>
// AJAX navigation — mempertahankan fullscreen saat pindah soal
(function () {
    // Teardown IIFE lama (terjadi saat body-swap dari panduan ke soal berikutnya)
    if (window._navTeardown) window._navTeardown();

    var mainEl    = document.getElementById('soal-main');
    var sidebarEl = document.getElementById('nav-sidebar');
    if (!mainEl) return;
    var submitting = false;

    function showToast(msg) {
        Swal.fire({
            icon: 'warning',
            title: 'Tidak Bisa Berpindah Subtes',
            text: msg,
            confirmButtonText: 'Oke',
            confirmButtonColor: '#00843D',
        });
    }

    function swapContent(doc, finalUrl) {
        var newMain    = doc.getElementById('soal-main');
        var newSidebar = doc.getElementById('nav-sidebar');

        if (!newMain) {
            // Cek apakah target adalah halaman panduan (antar subtes IST, dll.)
            var isPanduan = doc.querySelector('form[data-panduan-form]');
            if (isPanduan) {
                // Tetap dalam fullscreen — body swap (sama dengan handler di _monitor_tes)
                sessionStorage.setItem('tes_auto_enter', '1');
                history.pushState({}, doc.title || '', finalUrl);
                document.title = doc.title || '';
                document.body.innerHTML = doc.body.innerHTML;
                Array.from(document.body.querySelectorAll('script')).forEach(function (s) {
                    var ns = document.createElement('script');
                    if (s.src) { ns.src = s.src; ns.async = false; }
                    else { ns.textContent = s.textContent; }
                    s.parentNode.replaceChild(ns, s);
                });
                if (window.Alpine) Alpine.initTree(document.body);
            } else {
                // Halaman lain (mis. tes-selesai) — navigasi biasa
                window.location.href = finalUrl;
            }
            return;
        }

        // Swap DOM
        mainEl.parentNode.replaceChild(newMain, mainEl);
        mainEl = newMain;

        if (newSidebar && sidebarEl && sidebarEl.parentNode) {
            sidebarEl.parentNode.replaceChild(newSidebar, sidebarEl);
            sidebarEl = newSidebar;
            tampilkanNomorAktif();
        }

        // Increment versi agar timer soal lama yang masih jalan langsung berhenti sendiri
        window._soalNavVersion = (window._soalNavVersion || 0) + 1;

        // Re-init Alpine.js untuk timer & komponen baru
        if (window.Alpine) {
            Alpine.initTree(mainEl);
            if (sidebarEl) Alpine.initTree(sidebarEl);
        }

        history.pushState({}, '', finalUrl);

        submitting = false;

        // Reset flag isNavigating di monitor
        if (window._monitorResetNav) window._monitorResetNav();
    }

    async function navigate(url) {
        try {
            var res  = await fetch(url, { credentials: 'same-origin' });
            var html = await res.text();
            var doc  = new DOMParser().parseFromString(html, 'text/html');
            swapContent(doc, res.url);
        } catch (e) {
            window.location.href = url;
        }
    }

    async function navigatePost(form) {
        // Selama menyimpan, soal lama dikunci agar klik di sela pergantian tidak terlihat seolah tersimpan
        form.classList.add('pointer-events-none', 'opacity-60');
        try {
            var res  = await fetch(form.action, {
                method: 'POST',
                body:   new FormData(form),
                credentials: 'same-origin',
                redirect: 'follow',
            });
            if (!res.ok) { submitting = false; form.classList.remove('pointer-events-none', 'opacity-60'); window.location.reload(); return; }
            var html = await res.text();
            var doc  = new DOMParser().parseFromString(html, 'text/html');
            swapContent(doc, res.url);
        } catch (e) {
            submitting = false;
            form.classList.remove('pointer-events-none', 'opacity-60');
            form.submit();
        }
    }

    function getSubtesIst(nomor) {
        if (nomor <= 20) return 'SE';
        if (nomor <= 40) return 'WA';
        if (nomor <= 60) return 'AN';
        if (nomor <= 76) return 'GE';
        if (nomor <= 96) return 'RA';
        if (nomor <= 116) return 'ZR';
        if (nomor <= 136) return 'FA';
        if (nomor <= 156) return 'WU';
        return 'ME';
    }

    // Intercept <a> klik di sidebar & area soal
    function onNavClick(e) {
        var a = e.target.closest('#soal-main a[href], #nav-sidebar a[href]');
        if (!a) return;
        var url = a.href;
        if (!url || /^(javascript:|#)/.test(url)) return;

        // Selalu cegah browser follow link — kita yang kendalikan navigasi
        e.preventDefault();

        // Blokir navigasi lintas subtes IST
        if (mainEl && mainEl.dataset.isIst === '1' && mainEl.dataset.kodeSubtes && a.dataset.nomor) {
            var targetSubtes = getSubtesIst(parseInt(a.dataset.nomor));
            if (targetSubtes !== mainEl.dataset.kodeSubtes) {
                if (window._monitorResetNav) window._monitorResetNav();
                showToast('Selesaikan semua soal subtes ' + mainEl.dataset.kodeSubtes + ' terlebih dahulu sebelum berpindah ke subtes lain.');
                return;
            }
        }

        // Blokir pindah soal via sidebar jika per-soal timer aktif & belum dijawab & timer belum habis
        if (mainEl && mainEl.dataset.timerPerSoal === '1') {
            var timerFlag2 = document.getElementById('timer-expired-flag');
            var timerExpired2 = timerFlag2 && timerFlag2.value === '1';
            if (!timerExpired2) {
                var form2 = document.getElementById('form-jawaban');
                var adaJawaban2 = (form2 && form2.querySelector('input[name="opsi_id"]:checked')) ||
                    Array.from(document.querySelectorAll('input[name="jawaban_teks"], textarea[name="jawaban_teks"]'))
                        .some(function (t) { return t.value.trim() !== ''; });
                if (!adaJawaban2) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Jawaban Kosong',
                        text: 'Pilih jawaban terlebih dahulu, atau tunggu waktu habis untuk berpindah soal.',
                        confirmButtonText: 'Oke',
                        confirmButtonColor: '#00843D',
                    });
                    return;
                }
            }
        }

        // Tanpa timer per soal: simpan jawaban yang sudah dipilih sebelum pindah soal
        var formJawab = document.getElementById('form-jawaban');
        var tujuan = document.getElementById('tujuan-step');
        if (a.dataset.tujuanStep !== undefined && formJawab && tujuan && mainEl.dataset.timerPerSoal !== '1') {
            if (a.hasAttribute('data-current') || submitting) return;
            submitting = true;
            tujuan.value = a.dataset.tujuanStep;
            navigatePost(formJawab);
            return;
        }

        navigate(url);
    }

    // Intercept form submit (Selanjutnya, Selesaikan, Selesaikan Subtes)
    function onNavSubmit(e) {
        if (e.target.id !== 'form-jawaban') return;
        e.preventDefault();
        if (submitting) return;
        submitting = true;

        // Blokir submit manual jika per-soal timer aktif, timer belum habis, dan belum ada jawaban
        var timerFlag = document.getElementById('timer-expired-flag');
        var timerExpired = timerFlag && timerFlag.value === '1';
        if (!timerExpired && mainEl && mainEl.dataset.timerPerSoal === '1') {
            var adaJawaban = e.target.querySelector('input[name="opsi_id"]:checked') ||
                Array.from(e.target.querySelectorAll('input[name="jawaban_teks"], textarea[name="jawaban_teks"]'))
                    .some(function (t) { return t.value.trim() !== ''; });
            if (!adaJawaban) {
                submitting = false;
                Swal.fire({
                    icon: 'warning',
                    title: 'Jawaban Kosong',
                    text: 'Pilih jawaban terlebih dahulu, atau tunggu waktu habis untuk lanjut ke soal berikutnya.',
                    confirmButtonText: 'Oke',
                    confirmButtonColor: '#00843D',
                });
                return;
            }
        }

        navigatePost(e.target);
    }

    function onNavPopstate() {
        navigate(window.location.href);
    }

    // Pintasan: huruf A-E / angka 1-5 memilih opsi ke-n
    function onPintasan(e) {
        if (e.ctrlKey || e.metaKey || e.altKey || (e.target.matches && e.target.matches('input[type=text], input:not([type]), textarea'))) return;
        var k = e.key.toLowerCase();
        var idx = /^[a-e]$/.test(k) ? k.charCodeAt(0) - 97 : (/^[1-5]$/.test(k) ? parseInt(k, 10) - 1 : -1);
        var opsi = document.querySelectorAll('#form-jawaban input[name=opsi_id]');
        // Opsi berlabel huruf sendiri (soal ME) dipilih menurut hurufnya, selain itu menurut urutan
        var target = document.querySelector('#form-jawaban input[name=opsi_id][data-pintasan="' + k.toUpperCase() + '"]') || opsi[idx];
        if (idx < 0 || !target) return;
        e.preventDefault();
        target.checked = true;
        target.focus({ preventScroll: true });
    }

    // Nomor soal aktif selalu terlihat di panel daftar soal
    function tampilkanNomorAktif() {
        var aktif = document.querySelector('#nav-sidebar [data-current]');
        var wadah = aktif && aktif.closest('.overflow-y-auto');
        if (wadah) wadah.scrollTop = aktif.offsetTop - wadah.clientHeight / 2;
    }
    tampilkanNomorAktif();

    document.addEventListener('click',   onNavClick);
    document.addEventListener('submit',  onNavSubmit);
    window.addEventListener('popstate',  onNavPopstate);
    document.addEventListener('keydown', onPintasan);

    window._navTeardown = function () {
        document.removeEventListener('click',  onNavClick);
        document.removeEventListener('submit', onNavSubmit);
        window.removeEventListener('popstate', onNavPopstate);
        document.removeEventListener('keydown', onPintasan);
        window._navTeardown = null;
    };

    // Dipanggil dari modal Alpine (form.submit() tidak trigger event listener)
    window._soalSubmit = function () {
        var form = document.getElementById('form-jawaban');
        if (form) navigatePost(form);
    };
})();
</script>
@endsection
