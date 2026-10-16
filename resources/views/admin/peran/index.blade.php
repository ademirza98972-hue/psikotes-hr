@extends('layouts.admin', ['judulHalaman' => 'Peran & Izin'])

@section('content')
@use('App\Http\Controllers\Admin\PeranController')
@php
    $totalIzin = collect($modul)->sum(fn ($m) => count($m['izin']));
    $idWajibSuper = collect($modul)->pluck('izin')->flatten(1)->where('kode', 'peran.kelola')->pluck('id')->values();
    $dataForm = fn ($p) => [
        'id' => (string) $p->id, 'nama_peran' => $p->nama_peran, 'deskripsi' => $p->deskripsi ?? '',
        'izin' => $p->izin->pluck('id')->map(fn ($i) => (string) $i)->values()->all(),
        'sistem' => in_array($p->nama_peran, PeranController::PERAN_SISTEM, true),
        'peserta' => in_array($p->nama_peran, PeranController::PERAN_PESERTA, true),
        'super' => $p->nama_peran === PeranController::SUPER_ADMIN,
    ];
    // Form yang dibuka saat halaman dimuat: isian lama (validasi gagal) > ?ubah={id} > ?tambah=1
    if (old('_form')) {
        $asal = old('id') ? $peran->firstWhere('id', (int) old('id')) : null;
        $formAwal = ['mode' => old('_form'), 'data' => array_merge($asal ? $dataForm($asal) : [], [
            'nama_peran' => old('nama_peran', $asal?->nama_peran ?? ''), 'deskripsi' => old('deskripsi', ''),
            'izin' => array_map('strval', (array) old('izin', [])),
        ])];
    } elseif (($formAwal['mode'] ?? null) === 'ubah') {
        $formAwal['data'] = $dataForm($peran->firstWhere('id', $formAwal['id']));
    }
    $aktifAwal = (string) ($formAwal['data']['id'] ?? request('peran', $peran->first()?->id));

    $ikonPeran = fn ($d) => $d['super'] ? 'shield_person' : ($d['peserta'] ? 'badge' : 'admin_panel_settings');
    $warnaPeran = fn ($d) => $d['super'] ? 'bg-brand-ink text-white' : ($d['peserta'] ? 'bg-amber-100 text-amber-800' : 'bg-brand-green/10 text-brand-green-deep');
    // Tingkat akses satu modul untuk satu peran
    $tingkat = fn (array $m, $kode) => match ($n = collect($m['izin'])->whereIn('kode', $kode)->count()) {
        0 => ['Tidak ada akses', 'outline'],
        count($m['izin']) => ['Akses penuh', 'success'],
        default => ["Sebagian · {$n}/" . count($m['izin']), 'warning'],
    };
@endphp

<div class="mx-auto max-w-7xl space-y-6"
     x-data="kelolaPeran({ urlSimpan: @js(route('admin.peran.simpan')), urlDasar: @js(url('admin/peran')), formAwal: @js($formAwal), wajibSuper: @js($idWajibSuper), aktif: @js($aktifAwal) })">

    {{-- HEADER --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Peran &amp; Izin</h1>
            <p class="text-sm text-muted-foreground">Pilih peran untuk melihat menu dan aksi yang bisa dibuka penggunanya.</p>
        </div>
        <x-ui.button @click="bukaForm('tambah', {})">
            <span class="material-symbols-outlined">add</span>Tambah Peran
        </x-ui.button>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">

        {{-- DAFTAR PERAN --}}
        <x-ui.card class="overflow-hidden lg:sticky lg:top-4">
            <nav class="grid p-1.5" aria-label="Daftar peran">
                @foreach ($peran as $p)
                    @php $d = $dataForm($p); @endphp
                    <button type="button" @click="pilih('{{ $p->id }}')" :aria-current="aktif === '{{ $p->id }}'"
                            :class="aktif === '{{ $p->id }}' ? 'bg-muted' : 'hover:bg-muted/50'"
                            class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-left transition-colors">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg {{ $warnaPeran($d) }}">
                            <span class="material-symbols-outlined text-[18px]">{{ $ikonPeran($d) }}</span>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-1 text-sm font-medium">
                                <span class="truncate">{{ $p->nama_peran }}</span>
                                @if ($d['sistem'])<span class="material-symbols-outlined text-[14px] text-muted-foreground" title="Peran sistem">lock</span>@endif
                            </span>
                            <span class="block text-xs text-muted-foreground">{{ $p->pengguna_count }} pengguna · {{ $d['peserta'] ? 'peserta tes' : $p->izin_count . ' izin' }}</span>
                        </span>
                        <span class="material-symbols-outlined text-[18px] text-muted-foreground" x-show="aktif === '{{ $p->id }}'">chevron_right</span>
                    </button>
                @endforeach
            </nav>
        </x-ui.card>

        {{-- DETAIL PERAN --}}
        @foreach ($peran as $p)
            @php $d = $dataForm($p); $kode = $p->izin->pluck('kode_izin'); @endphp
            <section x-show="aktif === '{{ $p->id }}'" @if ((string) $p->id !== $aktifAwal) x-cloak @endif class="min-w-0 space-y-4">
                <x-ui.card class="p-5">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex min-w-0 items-start gap-4">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-xl {{ $warnaPeran($d) }}">
                                <span class="material-symbols-outlined">{{ $ikonPeran($d) }}</span>
                            </span>
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-xl font-semibold tracking-tight">{{ $p->nama_peran }}</h2>
                                    @if ($d['sistem'])
                                        <x-ui.badge variant="outline" title="Nama dipakai sistem; tidak bisa diganti atau dihapus"><span class="material-symbols-outlined text-[14px]">lock</span>Peran sistem</x-ui.badge>
                                    @endif
                                </div>
                                <p class="text-sm {{ $p->deskripsi ? 'text-muted-foreground' : 'italic text-muted-foreground/70' }}">{{ $p->deskripsi ?: 'Belum ada deskripsi.' }}</p>
                            </div>
                        </div>
                        <div class="flex shrink-0 gap-2">
                            <x-ui.button variant="outline" size="sm" @click="bukaForm('ubah', {{ Js::from($d) }})">
                                <span class="material-symbols-outlined">edit</span>Ubah
                            </x-ui.button>
                            @unless ($d['sistem'] || $p->pengguna_count)
                                <x-ui.button variant="ghost" size="icon-sm" class="hover:text-destructive" title="Hapus peran"
                                    @click="tanya({ judul: 'Hapus peran', pesan: {{ Js::from('Peran ' . $p->nama_peran . ' akan dipindahkan ke Data Terhapus.') }}, url: {{ Js::from(route('admin.peran.hapus', $p->id)) }} })">
                                    <span class="material-symbols-outlined">delete</span><span class="sr-only">Hapus {{ $p->nama_peran }}</span>
                                </x-ui.button>
                            @endunless
                        </div>
                    </div>

                    <div class="mt-5 grid gap-4 border-t border-border pt-4 sm:grid-cols-2">
                        <div class="flex items-center gap-3">
                            @if ($p->pengguna_count)
                                <div class="flex -space-x-2">
                                    @foreach ($p->contohPengguna as $u)
                                        <x-ui.avatar :name="$u->name" :src="$u->foto_profil ? asset('storage/' . $u->foto_profil) : null" size="size-7" class="ring-2 ring-card" />
                                    @endforeach
                                </div>
                            @endif
                            <p class="text-sm"><span class="font-semibold tabular-nums">{{ $p->pengguna_count }}</span> <span class="text-muted-foreground">pengguna memakai peran ini</span></p>
                        </div>
                        @unless ($d['peserta'])
                            <div class="grid gap-1.5">
                                <div class="flex items-center justify-between text-sm"><span class="text-muted-foreground">Izin aktif</span><span class="font-semibold tabular-nums">{{ $p->izin_count }}/{{ $totalIzin }}</span></div>
                                <x-ui.progress :value="$totalIzin ? $p->izin_count / $totalIzin * 100 : 0" />
                            </div>
                        @endunless
                    </div>
                </x-ui.card>

                @if ($d['peserta'])
                    <x-ui.card class="p-5">
                        <div class="flex gap-4">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-800"><span class="material-symbols-outlined text-[20px]">person</span></span>
                            <div class="grid gap-1.5 text-sm">
                                <p class="font-medium">Akun peserta tes, bukan pengelola</p>
                                <p class="text-muted-foreground">Pengguna peran ini masuk ke halaman peserta: melengkapi profil, melihat jadwal, dan mengerjakan tes yang ditugaskan. Mereka tidak bisa membuka menu admin, dan peran ini sengaja tidak bisa diberi izin admin karena izinnya berlaku untuk semua peserta sekaligus.</p>
                            </div>
                        </div>
                    </x-ui.card>
                @else
                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach ($modul as $m)
                            @php [$labelTingkat, $warnaTingkat] = $tingkat($m, $kode); $tidakAda = $warnaTingkat === 'outline'; @endphp
                            <x-ui.card class="{{ $tidakAda ? 'bg-muted/30' : '' }}">
                                <div class="flex items-start gap-3 p-4 pb-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg {{ $tidakAda ? 'bg-muted text-muted-foreground' : 'bg-primary/10 text-primary' }}">
                                        <span class="material-symbols-outlined text-[20px]">{{ $m['ikon'] }}</span>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-medium leading-tight {{ $tidakAda ? 'text-muted-foreground' : '' }}">{{ $m['label'] }}</p>
                                        <p class="mt-0.5 text-xs text-muted-foreground">{{ $m['ket'] }}</p>
                                    </div>
                                    <x-ui.badge :variant="$warnaTingkat" class="shrink-0">{{ $labelTingkat }}</x-ui.badge>
                                </div>
                                <ul class="grid gap-1 px-4 pb-4">
                                    @foreach ($m['izin'] as $iz)
                                        @php $punya = $kode->contains($iz['kode']); @endphp
                                        <li class="flex items-start gap-2 text-sm" title="{{ $iz['ket'] }}">
                                            <span class="material-symbols-outlined mt-px text-[18px] {{ $punya ? 'text-emerald-600' : 'text-muted-foreground/40' }}">{{ $punya ? 'check_circle' : 'do_not_disturb_on' }}</span>
                                            <span class="{{ $punya ? '' : 'text-muted-foreground' }}">{{ $iz['label'] }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </x-ui.card>
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach
    </div>

    {{-- MODAL TAMBAH / UBAH --}}
    <x-ui.dialog show="modalForm" maxWidth="sm:max-w-4xl">
        <div class="flex items-start gap-3 pr-6">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                <span class="material-symbols-outlined text-[20px]" x-text="mode === 'tambah' ? 'add_moderator' : 'edit'"></span>
            </span>
            <div class="grid gap-1">
                <h2 class="text-lg font-semibold leading-tight" x-text="mode === 'tambah' ? 'Tambah peran' : 'Ubah peran ' + form.nama_peran"></h2>
                <p class="text-sm text-muted-foreground">Aktifkan modul yang boleh dibuka, lalu atur aksi di dalamnya.</p>
            </div>
        </div>
        <form method="POST" :action="mode === 'tambah' ? urlSimpan : urlDasar + '/' + form.id" class="grid gap-5">
            @csrf
            <input type="hidden" name="_method" value="PATCH" :disabled="mode === 'tambah'">
            <input type="hidden" name="_form" :value="mode">
            <input type="hidden" name="id" :value="form.id">

            <div class="grid gap-4 sm:grid-cols-[16rem_minmax(0,1fr)]">
                <x-ui.field label="Nama peran" for="p-nama" error="nama_peran">
                    <x-ui.input id="p-nama" name="nama_peran" required maxlength="255" x-model="form.nama_peran" ::readonly="form.sistem" placeholder="Psikolog" />
                    <p x-show="form.sistem" class="flex items-center gap-1 text-xs text-muted-foreground"><span class="material-symbols-outlined text-[14px]">lock</span>Nama peran sistem tidak bisa diganti.</p>
                </x-ui.field>
                <x-ui.field label="Deskripsi (opsional)" for="p-desk" error="deskripsi">
                    <x-ui.input id="p-desk" name="deskripsi" maxlength="1000" x-model="form.deskripsi" placeholder="Tugas dan cakupan akses peran ini" />
                </x-ui.field>
            </div>

            <template x-if="form.peserta">
                <x-ui.alert variant="warning" icon="lock" title="Peran peserta tidak diberi izin admin">Izin di sini akan berlaku untuk semua akun peserta sekaligus, termasuk membuka halaman admin dan hasil tes orang lain. Hanya nama dan deskripsi yang bisa diubah.</x-ui.alert>
            </template>

            <div x-show="!form.peserta" class="grid gap-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm"><span class="font-semibold tabular-nums" x-text="form.izin.length"></span> <span class="text-muted-foreground">dari {{ $totalIzin }} izin aktif</span></p>
                    <div class="flex gap-2">
                        <x-ui.button variant="outline" size="sm" @click="form.izin = semuaId()">Aktifkan semua</x-ui.button>
                        <x-ui.button variant="ghost" size="sm" @click="form.izin = form.super ? [...wajibSuper] : []">Kosongkan</x-ui.button>
                    </div>
                </div>
                <div class="grid items-start gap-3 md:grid-cols-2">
                    @foreach ($modul as $m)
                        @php $idModul = collect($m['izin'])->pluck('id')->values(); @endphp
                        <div class="rounded-lg border border-border transition-colors" :class="jumlahDi({{ Js::from($idModul) }}) ? 'border-primary/40' : ''">
                            <label class="flex cursor-pointer items-start gap-3 p-3">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-md transition-colors"
                                      :class="jumlahDi({{ Js::from($idModul) }}) ? 'bg-primary/10 text-primary' : 'bg-muted text-muted-foreground'">
                                    <span class="material-symbols-outlined text-[18px]">{{ $m['ikon'] }}</span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-medium">{{ $m['label'] }}</span>
                                    <span class="block text-xs text-muted-foreground" x-text="jumlahDi({{ Js::from($idModul) }}) + ' dari {{ count($m['izin']) }} aksi aktif'"></span>
                                </span>
                                <x-ui.switch ::checked="jumlahDi({{ Js::from($idModul) }}) === {{ count($m['izin']) }}" @change="toggleKelompok({{ Js::from($idModul) }})" aria-label="Semua izin {{ $m['label'] }}" />
                            </label>
                            <div class="grid gap-0.5 border-t border-border p-1.5">
                                @foreach ($m['izin'] as $iz)
                                    <label class="flex cursor-pointer items-start gap-2.5 rounded-md px-2 py-1.5 hover:bg-muted/50">
                                        <x-ui.checkbox name="izin[]" value="{{ $iz['id'] }}" x-model="form.izin" class="mt-0.5"
                                            ::disabled="form.super && wajibSuper.includes('{{ $iz['id'] }}')" />
                                        <span class="min-w-0 flex-1 text-sm">
                                            <span class="flex flex-wrap items-center gap-1.5">
                                                {{ $iz['label'] }}
                                                @if ($iz['belum_dipakai'])<x-ui.badge variant="outline" class="text-[10px]">Belum dipakai</x-ui.badge>@endif
                                                <x-ui.badge x-show="form.super && wajibSuper.includes('{{ $iz['id'] }}')" variant="warning" class="text-[10px]">Wajib</x-ui.badge>
                                            </span>
                                            <span class="block text-xs text-muted-foreground">{{ $iz['ket'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                {{-- izin wajib Super Admin tetap terkirim walau checkbox-nya dinonaktifkan --}}
                <template x-for="id in (form.super ? wajibSuper : [])" :key="id"><input type="hidden" name="izin[]" :value="id"></template>
                @foreach (['izin', 'izin.*'] as $e)
                    @error($e)<p class="text-xs font-medium text-destructive">{{ $message }}</p>@enderror
                @endforeach
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-border pt-4 sm:flex-row sm:justify-end">
                <x-ui.button variant="outline" @click="modalForm = false">Batal</x-ui.button>
                <x-ui.button type="submit"><span class="material-symbols-outlined">save</span><span x-text="mode === 'tambah' ? 'Simpan peran' : 'Simpan perubahan'"></span></x-ui.button>
            </div>
        </form>
    </x-ui.dialog>

    @include('admin.alat-tes._konfirmasi')
</div>

<script>
function kelolaPeran(cfg) {
    const kosong = () => ({ id: '', nama_peran: '', deskripsi: '', izin: [], sistem: false, peserta: false, super: false });
    return {
        ...cfg,
        modalForm: false, mode: 'tambah', form: kosong(),
        konfirmasi: { buka: false, judul: '', pesan: '', url: '', label: 'Hapus' },
        init() { if (cfg.formAwal?.data || cfg.formAwal?.mode === 'tambah') this.bukaForm(cfg.formAwal.mode, cfg.formAwal.data ?? {}); },
        pilih(id) { this.aktif = id; const u = new URL(location); u.searchParams.set('peran', id); u.searchParams.delete('ubah'); u.searchParams.delete('tambah'); history.replaceState(null, '', u); },
        bukaForm(mode, data) { this.mode = mode; this.form = { ...kosong(), ...data }; this.modalForm = true; },
        semuaId() { return [...document.querySelectorAll('[name="izin[]"][type=checkbox]')].map(el => el.value); },
        jumlahDi(ids) { return ids.filter(id => this.form.izin.includes(id)).length; },
        toggleKelompok(ids) {
            this.form.izin = this.jumlahDi(ids) === ids.length
                ? this.form.izin.filter(id => !ids.includes(id) || (this.form.super && this.wajibSuper.includes(id)))
                : [...new Set([...this.form.izin, ...ids])];
        },
        tanya(opsi) { this.konfirmasi = { label: 'Hapus', ...opsi, buka: true }; },
    };
}
</script>
@endsection
