@extends('layouts.admin', ['judulHalaman' => 'Admin & Staff'])

@section('content')
@use('App\Http\Controllers\Admin\PeranController')
@php
    $angka = fn ($n) => number_format((int) $n, 0, ',', '.');
    $tgl = fn ($d) => $d?->locale('id')->translatedFormat('j M Y') ?? '–';
    $adaFilter = $kataKunci || $filterPeran || $filterStatus;
    $idSuper = (string) $semuaPeran->firstWhere('nama_peran', PeranController::SUPER_ADMIN)?->id;
    $isSuper = fn ($u) => $u->peran?->nama_peran === PeranController::SUPER_ADMIN;

    $dataForm = fn ($u) => [
        'id' => (string) $u->id, 'name' => $u->name, 'email' => $u->email,
        'peran_id' => (string) $u->peran_id, 'status' => $u->status,
        'diriSendiri' => $u->id === auth()->id(),
    ];
    // Form yang dibuka saat halaman dimuat: isian lama (validasi gagal) > ?ubah={id} > ?tambah=1
    $formAwal = match (true) {
        (bool) old('_form') => ['mode' => old('_form'), 'data' => [
            'id' => (string) old('id', ''), 'name' => old('name', ''), 'email' => old('email', ''),
            'peran_id' => (string) old('peran_id', ''), 'status' => old('status', 'aktif'),
            'diriSendiri' => (int) old('id') === auth()->id(),
        ]],
        (bool) $bukaUbah => ['mode' => 'ubah', 'data' => $dataForm($bukaUbah)],
        $bukaTambah => ['mode' => 'tambah', 'data' => []],
        default => null,
    };
@endphp

<div class="mx-auto max-w-7xl space-y-6"
     x-data="kelolaAdmin({ urlSimpan: @js(route('admin.pengguna-admin.simpan')), urlDasar: @js(url('admin/pengguna-admin')), formAwal: @js($formAwal), idSuper: @js($idSuper) })">

    {{-- HEADER --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Admin &amp; Staff</h1>
            <p class="text-sm text-muted-foreground">Akun pengelola sistem. Hak akses tiap akun mengikuti perannya di <a href="{{ route('admin.peran.index') }}" class="font-medium text-primary hover:underline">Peran &amp; Izin</a>.</p>
        </div>
        <x-ui.button @click="bukaForm('tambah', {})">
            <span class="material-symbols-outlined">person_add</span>Tambah Pengguna
        </x-ui.button>
    </div>

    {{-- RINGKASAN: status (pintasan filter) + sebaran peran --}}
    <x-ui.card class="overflow-hidden">
        <div class="grid grid-cols-3 gap-px bg-border lg:grid-cols-[repeat(3,minmax(0,1fr))_minmax(0,2fr)]">
            @foreach ([
                ['Total akun', $ringkasan->total, 'groups', 'text-brand-indigo bg-brand-indigo/10', null],
                ['Aktif', $ringkasan->aktif, 'check_circle', 'text-brand-green-deep bg-brand-green/10', 'aktif'],
                ['Nonaktif', $ringkasan->nonaktif, 'block', 'text-muted-foreground bg-muted', 'nonaktif'],
            ] as [$judul, $nilai, $ikon, $warna, $status])
                @php $terpilih = $filterStatus === $status; @endphp
                <a href="{{ route('admin.pengguna-admin.index', array_filter(['status' => $terpilih ? null : $status, 'peran' => $filterPeran, 'cari' => $kataKunci])) }}"
                   @if ($terpilih) aria-current="true" @endif
                   class="relative flex items-center gap-3 bg-card px-4 py-4 transition-colors hover:bg-muted/40 sm:px-5">
                    @if ($terpilih)<span class="absolute inset-x-0 bottom-0 h-0.5 bg-brand-green" aria-hidden="true"></span>@endif
                    <span class="hidden size-9 shrink-0 items-center justify-center rounded-lg sm:flex {{ $warna }}"><span class="material-symbols-outlined text-[20px]">{{ $ikon }}</span></span>
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium text-muted-foreground">{{ $judul }}</p>
                        <p class="text-xl font-semibold tabular-nums">{{ $angka($nilai) }}</p>
                    </div>
                </a>
            @endforeach
            <div class="col-span-3 flex flex-wrap content-center items-center gap-1.5 bg-card px-4 py-3 sm:px-5 lg:col-span-1">
                <span class="mr-1 text-xs font-medium text-muted-foreground">Per peran</span>
                @foreach ($semuaPeran->where('pengguna_count', '>', 0) as $p)
                    @php $terpilih = (string) $filterPeran === (string) $p->id; @endphp
                    <a href="{{ route('admin.pengguna-admin.index', array_filter(['peran' => $terpilih ? null : $p->id, 'status' => $filterStatus, 'cari' => $kataKunci])) }}"
                       class="inline-flex items-center gap-1.5 rounded-md border px-2 py-1 text-xs transition-colors {{ $terpilih ? 'border-primary bg-primary/5 text-primary' : 'border-border hover:bg-muted' }}">
                        {{ $p->nama_peran }}<span class="font-semibold tabular-nums">{{ $p->pengguna_count }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </x-ui.card>

    {{-- DAFTAR --}}
    <x-ui.card>
        <form method="GET" action="{{ route('admin.pengguna-admin.index') }}"
              class="grid gap-2 border-b border-border p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_13rem_13rem_auto]">
            <div class="relative sm:col-span-2 lg:col-span-1">
                <span class="material-symbols-outlined pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[18px] text-muted-foreground">search</span>
                <x-ui.input type="search" name="cari" value="{{ $kataKunci }}" placeholder="Cari nama atau email" aria-label="Cari nama atau email" class="pl-9" />
            </div>
            <x-ui.select name="peran" aria-label="Filter peran" onchange="this.form.submit()">
                <option value="">Semua peran</option>
                @foreach ($semuaPeran as $p)
                    <option value="{{ $p->id }}" @selected((string) $filterPeran === (string) $p->id)>{{ $p->nama_peran }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select name="status" aria-label="Filter status" onchange="this.form.submit()">
                <option value="">Semua status</option>
                <option value="aktif" @selected($filterStatus === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected($filterStatus === 'nonaktif')>Nonaktif</option>
            </x-ui.select>
            <div class="flex gap-2 sm:col-span-2 lg:col-span-1">
                <x-ui.button type="submit" variant="secondary" class="flex-1 lg:flex-none">Cari</x-ui.button>
                @if ($adaFilter)
                    <x-ui.button variant="ghost" :href="route('admin.pengguna-admin.index')" class="flex-1 lg:flex-none"><span class="material-symbols-outlined">close</span>Reset</x-ui.button>
                @endif
            </div>
        </form>

        {{-- Tanpa pembungkus overflow agar menu aksi tidak terpotong; kolom sekunder disembunyikan di layar sempit --}}
        <table class="w-full text-sm">
            <caption class="sr-only">Daftar admin dan staff</caption>
            <thead>
                <tr class="border-b border-border">
                    <x-ui.th class="pl-4 lg:pl-5">Pengguna</x-ui.th>
                    <x-ui.th class="hidden md:table-cell">Peran</x-ui.th>
                    <x-ui.th class="hidden sm:table-cell">Status</x-ui.th>
                    <x-ui.th class="hidden lg:table-cell">Ditambahkan</x-ui.th>
                    <x-ui.th class="pr-4 text-right"><span class="sr-only">Aksi</span></x-ui.th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pengguna as $u)
                    @php
                        $saya = $u->id === auth()->id();
                        $super = $isSuper($u);
                        $terkunci = $super && ! $sayaSuper;
                        $aktif = $u->status === 'aktif';
                        $badgeStatus = '<span class="size-1.5 rounded-full ' . ($aktif ? 'bg-emerald-500' : 'bg-zinc-400') . '"></span>' . ($aktif ? 'Aktif' : 'Nonaktif');
                        $badgePeran = '<span class="material-symbols-outlined text-[14px]">' . ($super ? 'shield_person' : 'admin_panel_settings') . '</span>' . e($u->peran?->nama_peran);
                    @endphp
                    <tr class="border-b border-border transition-colors last:border-0 hover:bg-muted/40 {{ $aktif ? '' : 'text-muted-foreground' }}">
                        <x-ui.td class="whitespace-normal! pl-4 lg:pl-5">
                            <div class="flex items-center gap-3">
                                <x-ui.avatar :name="$u->name" :src="$u->foto_profil ? asset('storage/' . $u->foto_profil) : null" size="size-9" />
                                <div class="min-w-0">
                                    <p class="flex flex-wrap items-center gap-1.5 font-medium {{ $aktif ? 'text-foreground' : '' }}">
                                        {{ $u->name }}
                                        @if ($saya)<x-ui.badge variant="secondary">Anda</x-ui.badge>@endif
                                    </p>
                                    <p class="break-all text-xs text-muted-foreground">{{ $u->email }}</p>
                                    <div class="mt-1.5 flex flex-wrap gap-1 md:hidden">
                                        <x-ui.badge :variant="$super ? 'default' : 'outline'">{!! $badgePeran !!}</x-ui.badge>
                                        <x-ui.badge :variant="$aktif ? 'success' : 'secondary'" class="sm:hidden">{!! $badgeStatus !!}</x-ui.badge>
                                    </div>
                                </div>
                            </div>
                        </x-ui.td>
                        <x-ui.td class="hidden md:table-cell">
                            <a href="{{ route('admin.peran.index', ['peran' => $u->peran_id]) }}" title="Lihat izin peran ini">
                                <x-ui.badge :variant="$super ? 'default' : 'outline'" class="hover:bg-muted {{ $super ? 'hover:bg-primary/90' : '' }}">{!! $badgePeran !!}</x-ui.badge>
                            </a>
                        </x-ui.td>
                        <x-ui.td class="hidden sm:table-cell"><x-ui.badge :variant="$aktif ? 'success' : 'secondary'">{!! $badgeStatus !!}</x-ui.badge></x-ui.td>
                        <x-ui.td class="hidden tabular-nums text-muted-foreground lg:table-cell">{{ $tgl($u->created_at) }}</x-ui.td>
                        <x-ui.td class="pr-4 text-right">
                            @if ($terkunci)
                                <span class="inline-flex size-8 items-center justify-center text-muted-foreground" title="Hanya Super Admin yang dapat mengubah akun Super Admin">
                                    <span class="material-symbols-outlined text-[18px]">lock</span>
                                </span>
                            @else
                                <div class="flex items-center justify-end gap-1">
                                    <x-ui.button variant="ghost" size="icon-sm" title="Ubah" @click="bukaForm('ubah', {{ Js::from($dataForm($u)) }})">
                                        <span class="material-symbols-outlined">edit</span><span class="sr-only">Ubah {{ $u->name }}</span>
                                    </x-ui.button>
                                    @unless ($saya)
                                        <x-ui.dropdown-menu width="w-52">
                                            <x-slot:trigger>
                                                <x-ui.button variant="ghost" size="icon-sm" title="Aksi lainnya">
                                                    <span class="material-symbols-outlined">more_vert</span><span class="sr-only">Aksi lainnya untuk {{ $u->name }}</span>
                                                </x-ui.button>
                                            </x-slot:trigger>
                                            <form method="POST" action="{{ route('admin.pengguna-admin.toggle-status', $u->id) }}">
                                                @csrf @method('PATCH')
                                                <x-ui.dropdown-item type="submit" :icon="$aktif ? 'block' : 'check_circle'">{{ $aktif ? 'Nonaktifkan akun' : 'Aktifkan akun' }}</x-ui.dropdown-item>
                                            </form>
                                            <x-ui.separator class="-mx-1 my-1 w-auto!" />
                                            <x-ui.dropdown-item icon="delete" variant="destructive"
                                                @click="tanya({ judul: 'Hapus pengguna', pesan: {{ Js::from('Akun ' . $u->name . ' akan dipindahkan ke Data Terhapus dan tidak bisa login lagi.') }}, url: {{ Js::from(route('admin.pengguna-admin.hapus', $u->id)) }} })">
                                                Hapus
                                            </x-ui.dropdown-item>
                                        </x-ui.dropdown-menu>
                                    @endunless
                                </div>
                            @endif
                        </x-ui.td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            @if ($adaFilter)
                                <x-ui.empty icon="search_off" title="Tidak ada hasil yang cocok" description="Ubah kata kunci atau filter pencarian.">
                                    <x-ui.button variant="outline" size="sm" :href="route('admin.pengguna-admin.index')">Reset filter</x-ui.button>
                                </x-ui.empty>
                            @else
                                <x-ui.empty icon="manage_accounts" title="Belum ada admin atau staff" description="Tambahkan akun pengelola dan pilih perannya." />
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($pengguna->hasPages())
            <div class="flex justify-center border-t border-border p-4">{{ $pengguna->onEachSide(1)->links() }}</div>
        @endif
    </x-ui.card>

    {{-- MODAL TAMBAH / UBAH --}}
    <x-ui.dialog show="modalForm" maxWidth="sm:max-w-2xl">
        <div class="flex items-start gap-3 pr-6">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                <span class="material-symbols-outlined text-[20px]" x-text="mode === 'tambah' ? 'person_add' : 'manage_accounts'"></span>
            </span>
            <div class="grid gap-1">
                <h2 class="text-lg font-semibold leading-tight" x-text="mode === 'tambah' ? 'Tambah admin / staff' : 'Ubah ' + form.name"></h2>
                <p class="text-sm text-muted-foreground">Pengguna login dengan email dan password ini, lalu hanya melihat menu sesuai perannya.</p>
            </div>
        </div>
        <form method="POST" :action="mode === 'tambah' ? urlSimpan : urlDasar + '/' + form.id" class="grid gap-5">
            @csrf
            <input type="hidden" name="_method" value="PATCH" :disabled="mode === 'tambah'">
            <input type="hidden" name="_form" :value="mode">
            <input type="hidden" name="id" :value="form.id">

            <fieldset class="grid gap-4 sm:grid-cols-2">
                <legend class="mb-3 text-xs font-semibold uppercase tracking-wider text-muted-foreground">Identitas</legend>
                <x-ui.field label="Nama lengkap" for="a-nama" error="name">
                    <x-ui.input id="a-nama" name="name" required maxlength="255" x-model="form.name" placeholder="Budi Santoso" autocomplete="off" />
                </x-ui.field>
                <x-ui.field label="Email" for="a-email" error="email">
                    <x-ui.input id="a-email" name="email" type="email" required maxlength="255" x-model="form.email" placeholder="nama@perusahaan.com" autocomplete="off" />
                </x-ui.field>
            </fieldset>

            <fieldset class="grid gap-2">
                <legend class="mb-3 text-xs font-semibold uppercase tracking-wider text-muted-foreground">Peran</legend>
                <x-ui.alert x-show="form.diriSendiri" icon="lock">Peran dan status akun Anda sendiri tidak bisa diubah dari sini, agar Anda tidak terkunci keluar.</x-ui.alert>
                {{-- akun sendiri: nilai tetap terkirim walau pilihan dikunci --}}
                <template x-if="form.diriSendiri">
                    <div><input type="hidden" name="peran_id" :value="form.peran_id"><input type="hidden" name="status" :value="form.status"></div>
                </template>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($semuaPeran as $p)
                        @php $pSuper = $p->nama_peran === PeranController::SUPER_ADMIN; $nonaktif = $pSuper && ! $sayaSuper; @endphp
                        <label class="flex items-start gap-3 rounded-lg border border-border p-3 transition-colors has-checked:border-primary has-checked:bg-primary/5 has-disabled:cursor-not-allowed has-disabled:opacity-60 {{ $nonaktif ? '' : 'cursor-pointer' }}"
                               @if ($nonaktif) title="Hanya Super Admin yang dapat memberikan peran Super Admin" @endif>
                            <input type="radio" name="peran_id" value="{{ $p->id }}" x-model="form.peran_id" required class="mt-0.5 size-4 accent-primary"
                                   :disabled="form.diriSendiri || {{ $nonaktif ? 'true' : 'false' }}">
                            <span class="grid min-w-0 gap-0.5">
                                <span class="flex items-center gap-1.5 text-sm font-medium">
                                    <span class="material-symbols-outlined text-[16px] text-muted-foreground">{{ $pSuper ? 'shield_person' : 'admin_panel_settings' }}</span>{{ $p->nama_peran }}
                                </span>
                                <span class="line-clamp-2 text-xs text-muted-foreground">{{ $p->deskripsi ?: 'Belum ada deskripsi.' }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <p class="text-xs text-muted-foreground">Rincian menu tiap peran ada di <a href="{{ route('admin.peran.index') }}" target="_blank" class="font-medium text-primary hover:underline">Peran &amp; Izin</a>.</p>
                @error('peran_id')<p class="text-xs font-medium text-destructive">{{ $message }}</p>@enderror
            </fieldset>

            <fieldset class="grid gap-4 sm:grid-cols-2">
                <legend class="mb-3 text-xs font-semibold uppercase tracking-wider text-muted-foreground">Akun</legend>
                <x-ui.field label="Status" class="sm:col-span-2">
                    <div class="grid grid-cols-2 gap-2">
                        @foreach (['aktif' => ['Aktif', 'Bisa login.'], 'nonaktif' => ['Nonaktif', 'Tidak bisa login; data tetap ada.']] as $nilai => [$label, $ket])
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-border p-3 transition-colors has-checked:border-primary has-checked:bg-primary/5 has-disabled:cursor-not-allowed has-disabled:opacity-60">
                                <input type="radio" name="status" value="{{ $nilai }}" x-model="form.status" class="mt-0.5 size-4 accent-primary" :disabled="form.diriSendiri">
                                <span class="grid gap-0.5"><span class="text-sm font-medium">{{ $label }}</span><span class="text-xs text-muted-foreground">{{ $ket }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </x-ui.field>
                <x-ui.field for="a-pass" error="password">
                    <x-ui.label for="a-pass"><span x-text="mode === 'tambah' ? 'Password' : 'Password baru (opsional)'"></span></x-ui.label>
                    <x-ui.input-password id="a-pass" name="password" minlength="8" autocomplete="new-password" ::required="mode === 'tambah'" placeholder="Minimal 8 karakter" />
                    <p x-show="mode === 'ubah'" class="text-xs text-muted-foreground">Kosongkan bila tidak diganti.</p>
                </x-ui.field>
                <x-ui.field label="Konfirmasi password" for="a-pass2">
                    <x-ui.input-password id="a-pass2" name="password_confirmation" minlength="8" autocomplete="new-password" ::required="mode === 'tambah'" placeholder="Ulangi password" />
                </x-ui.field>
            </fieldset>

            <div class="flex flex-col-reverse gap-2 border-t border-border pt-4 sm:flex-row sm:justify-end">
                <x-ui.button variant="outline" @click="modalForm = false">Batal</x-ui.button>
                <x-ui.button type="submit"><span class="material-symbols-outlined">save</span><span x-text="mode === 'tambah' ? 'Simpan pengguna' : 'Simpan perubahan'"></span></x-ui.button>
            </div>
        </form>
    </x-ui.dialog>

    @include('admin.alat-tes._konfirmasi')
</div>

<script>
function kelolaAdmin(cfg) {
    const kosong = () => ({ id: '', name: '', email: '', peran_id: '', status: 'aktif', diriSendiri: false });
    return {
        ...cfg,
        modalForm: false, mode: 'tambah', form: kosong(),
        konfirmasi: { buka: false, judul: '', pesan: '', url: '', label: 'Hapus' },
        init() { if (cfg.formAwal) this.bukaForm(cfg.formAwal.mode, cfg.formAwal.data); },
        bukaForm(mode, data) { this.mode = mode; this.form = { ...kosong(), ...data }; this.modalForm = true; },
        tanya(opsi) { this.konfirmasi = { label: 'Hapus', ...opsi, buka: true }; },
    };
}
</script>
@endsection
