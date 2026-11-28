{{-- Contoh soal "pilih 1 dari 2 pernyataan" dengan tampilan kartu yang sama persis seperti di halaman soal.
     $pernyataan: [teks A, teks B], $petunjuk: kalimat di atas pilihan --}}
<x-ui.card class="overflow-hidden" x-data="{ pilih: null }">
    <div class="flex items-center gap-2 border-b border-border px-5 py-3">
        <span class="material-symbols-outlined text-[18px] text-brand-teal">touch_app</span>
        <h2 class="text-sm font-semibold">Coba Contoh Soal</h2>
    </div>
    <div class="space-y-4 p-5">
        <p class="text-sm font-medium">{{ $petunjuk }}</p>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach ($pernyataan as $i => $teks)
                <label class="group relative flex cursor-pointer items-start gap-3 rounded-xl border-2 border-border bg-card p-4 transition-colors hover:border-primary/40 hover:bg-primary/[0.03] has-checked:border-primary has-checked:bg-primary/10 has-checked:shadow-sm has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50">
                    <input type="radio" name="contoh_pilihan" value="{{ $i }}" x-model="pilih" class="sr-only">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg border-2 border-border text-sm font-bold text-muted-foreground transition-colors group-has-checked:border-primary group-has-checked:bg-primary group-has-checked:text-primary-foreground">{{ chr(65 + $i) }}</span>
                    <span class="pr-5 pt-0.5 text-sm leading-relaxed">{{ $teks }}</span>
                    <span class="material-symbols-outlined absolute right-2.5 top-2.5 text-[20px] text-primary opacity-0 transition-opacity group-has-checked:opacity-100">check_circle</span>
                </label>
            @endforeach
        </div>
        <p class="flex items-start gap-2 text-xs text-muted-foreground" x-show="pilih === null">
            <span class="material-symbols-outlined text-[16px]">info</span>Klik salah satu kartu, atau tekan A / B di keyboard saat tes.
        </p>
        <p class="flex items-start gap-2 text-xs text-emerald-700" x-show="pilih !== null" x-cloak>
            <span class="material-symbols-outlined text-[16px]">check_circle</span>{{ $setelahPilih }}
        </p>
    </div>
</x-ui.card>
