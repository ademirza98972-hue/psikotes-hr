@extends('layouts.' . (in_array(auth()->user()->tipe_akun, ['kandidat', 'karyawan']) ? 'peserta' : 'admin'), ['judulHalaman' => 'Profil Saya'])

@php
    $tipe = $user->tipe_akun;
    $dataKaryawan = $user->dataKaryawan;
    $profilKandidat = $user->profilKandidat;
    // Hanya karyawan/kandidat yang punya tabel data diri; admin & staff cukup akun
    $profil = $tipe === 'karyawan' ? $dataKaryawan : ($tipe === 'kandidat' ? $profilKandidat : null);
    $tanggalLahir = $profil?->tanggal_lahir;

    $labelTipe = ['karyawan' => 'Karyawan', 'kandidat' => 'Kandidat'][$tipe] ?? ($user->peran?->nama_peran ?? 'Admin');
    $badgeStatus = ['aktif' => ['success', 'Aktif'], 'menunggu_verifikasi' => ['warning', 'Menunggu verifikasi'], 'nonaktif' => ['outline', 'Nonaktif'], 'ditolak' => ['danger', 'Ditolak']][$user->status] ?? null;

    $info = array_filter([
        ['Nama lengkap', $user->name, 'person'],
        ['Email', $user->email, 'mail'],
        $tipe === 'karyawan' ? ['ID karyawan', $user->id_karyawan ?? '–', 'badge', true] : null,
        $tipe === 'karyawan' ? ['NIK karyawan', $dataKaryawan?->nik_karyawan ?? '–', 'fingerprint', true] : null,
        $tipe === 'karyawan' ? ['Departemen', $dataKaryawan?->departemen?->nama_departemen ?? '–', 'apartment'] : null,
        $tipe === 'karyawan' ? ['Posisi', $dataKaryawan?->posisi?->nama_posisi ?? '–', 'work'] : null,
        $tipe === 'kandidat' ? ['NIK KTP', $profilKandidat?->nik_kandidat ?? '–', 'fingerprint', true] : null,
        $tipe === 'kandidat' ? ['Posisi dilamar', $profilKandidat?->posisi?->nama_posisi ?? '–', 'work'] : null,
        $tipe === 'kandidat' ? ['Pendidikan terakhir', daftar_pendidikan()[$profilKandidat?->pendidikan_terakhir] ?? $profilKandidat?->pendidikan_terakhir ?? '–', 'school'] : null,
    ]);
@endphp

@section('content')
<div class="mx-auto max-w-5xl space-y-6">

    <div class="space-y-1">
        <h1 class="text-2xl font-semibold tracking-tight">Profil Saya</h1>
        <p class="text-sm text-muted-foreground">Data akun, foto profil, dan password Anda.</p>
    </div>

    @if ($user->must_change_password)
        <x-ui.alert variant="warning" icon="key" title="Anda masih memakai password sementara">
            Password ini dibuat oleh HR. Ganti di bagian <a href="#password" class="font-medium underline underline-offset-2">Ubah Password</a> sebelum memakai aplikasi.
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">

        {{-- KARTU AKUN + FOTO --}}
        <x-ui.card class="overflow-hidden">
            <form method="POST" action="{{ route('profil.unggah-foto') }}" enctype="multipart/form-data"
                  class="flex flex-col items-center gap-4 px-6 py-6 text-center" x-data="{ memuat: false }"
                  @submit="memuat = true">
                @csrf
                <div class="relative">
                    <span class="flex size-24 items-center justify-center overflow-hidden rounded-full bg-brand-green/10 text-3xl font-semibold text-brand-green-deep ring-4 ring-background outline outline-1 outline-border">
                        @if ($user->foto_profil)
                            <img src="{{ asset('storage/' . $user->foto_profil) }}" alt="Foto profil {{ $user->name }}" class="size-full object-cover">
                        @else
                            {{ mb_strtoupper(mb_substr(trim($user->name), 0, 1)) }}
                        @endif
                    </span>
                    <label for="foto_profil" title="Ganti foto"
                           class="absolute -bottom-1 -right-1 flex size-8 cursor-pointer items-center justify-center rounded-full border border-border bg-background text-muted-foreground shadow-xs transition-colors hover:text-foreground focus-within:ring-[3px] focus-within:ring-ring/50">
                        <span class="material-symbols-outlined text-[18px]" x-text="memuat ? 'progress_activity' : 'photo_camera'" :class="memuat && 'animate-spin'">photo_camera</span>
                        <span class="sr-only">Ganti foto profil</span>
                        <input id="foto_profil" name="foto_profil" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only"
                               @change="if ($el.files.length) { memuat = true; $el.form.submit() }">
                    </label>
                </div>
                <div class="min-w-0 space-y-1">
                    <p class="font-semibold leading-tight">{{ $user->name }}</p>
                    <p class="truncate text-sm text-muted-foreground">{{ $user->email }}</p>
                </div>
                <div class="flex flex-wrap justify-center gap-1.5">
                    <x-ui.badge variant="secondary">{{ $labelTipe }}</x-ui.badge>
                    @if ($badgeStatus)
                        <x-ui.badge :variant="$badgeStatus[0]">{{ $badgeStatus[1] }}</x-ui.badge>
                    @endif
                </div>
                @error('foto_profil')
                    <p class="text-xs font-medium text-destructive">{{ $message }}</p>
                @else
                    <p class="text-xs text-muted-foreground">Klik ikon kamera untuk mengganti foto. JPG, PNG, atau WebP, maks. 2 MB.</p>
                @enderror
            </form>
        </x-ui.card>

        <div class="min-w-0 space-y-6">

            {{-- DATA DIRI --}}
            <x-ui.card class="overflow-hidden">
                <div class="flex items-center gap-2 border-b border-border px-5 py-3">
                    <span class="material-symbols-outlined text-[18px] text-brand-teal">badge</span>
                    <h2 class="text-sm font-semibold">Data Diri</h2>
                </div>
                <dl class="grid grid-cols-1 gap-px bg-border sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                    @foreach ($info as $baris)
                        <div class="flex min-w-0 items-start gap-3 bg-card px-5 py-3">
                            <span class="material-symbols-outlined mt-0.5 text-[18px] text-muted-foreground">{{ $baris[2] }}</span>
                            <div class="min-w-0">
                                <dt class="text-xs text-muted-foreground">{{ $baris[0] }}</dt>
                                <dd class="text-sm font-medium [overflow-wrap:anywhere] {{ ($baris[3] ?? false) ? 'font-mono' : '' }}">{{ $baris[1] }}</dd>
                            </div>
                        </div>
                    @endforeach
                    @if (count($info) % 2)
                        <div class="hidden bg-card sm:block lg:hidden xl:block"></div>
                    @endif
                </dl>
                <p class="flex items-center gap-1.5 border-t border-border px-5 py-2.5 text-xs text-muted-foreground">
                    <span class="material-symbols-outlined text-[14px]">info</span>{{ in_array($tipe, ['kandidat', 'karyawan'], true) ? 'Data di atas hanya bisa diubah oleh Admin/HR.' : 'Nama dan email diubah lewat menu Admin & Staff.' }}
                </p>

                @if ($profil)
                    <form method="POST" action="{{ route('profil.perbarui') }}" class="space-y-4 border-t border-border px-5 py-5">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <x-ui.field label="Tanggal lahir" for="tanggal_lahir" error="tanggal_lahir"
                                        description="Pastikan sesuai KTP.">
                                <x-ui.input id="tanggal_lahir" name="tanggal_lahir" type="date" max="{{ now()->toDateString() }}"
                                            value="{{ old('tanggal_lahir', $tanggalLahir ? \Carbon\Carbon::parse($tanggalLahir)->format('Y-m-d') : '') }}"
                                            :aria-invalid="$errors->has('tanggal_lahir') ? 'true' : null" />
                            </x-ui.field>
                            <x-ui.field label="No. HP" for="no_hp" error="no_hp">
                                <x-ui.input id="no_hp" name="no_hp" type="tel" inputmode="tel" maxlength="20" required placeholder="0812xxxxxxxx"
                                            value="{{ old('no_hp', $profil->no_hp) }}"
                                            :aria-invalid="$errors->has('no_hp') ? 'true' : null" />
                            </x-ui.field>
                        </div>
                        <div class="flex justify-end">
                            <x-ui.button type="submit"><span class="material-symbols-outlined">save</span>Simpan</x-ui.button>
                        </div>
                    </form>
                @elseif (in_array($tipe, ['karyawan', 'kandidat']))
                    <div class="border-t border-border p-5">
                        <x-ui.alert variant="warning" icon="person_alert">Data {{ $tipe }} Anda belum lengkap. Hubungi Admin/HR.</x-ui.alert>
                    </div>
                @endif
            </x-ui.card>

            {{-- PASSWORD --}}
            <x-ui.card id="password" class="scroll-mt-20 overflow-hidden">
                <div class="flex items-center gap-2 border-b border-border px-5 py-3">
                    <span class="material-symbols-outlined text-[18px] text-brand-teal">lock</span>
                    <h2 class="text-sm font-semibold">Ubah Password</h2>
                </div>
                <form method="POST" action="{{ route('profil.ubah-password') }}" class="space-y-4 px-5 py-5">
                    @csrf
                    @method('PUT')
                    <x-ui.field label="Password lama" for="password_lama" error="password_lama" class="sm:max-w-[calc(50%-0.5rem)]">
                        <x-ui.input-password id="password_lama" name="password_lama" required autocomplete="current-password"
                                             :aria-invalid="$errors->has('password_lama') ? 'true' : null" />
                    </x-ui.field>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <x-ui.field label="Password baru" for="password_baru" error="password_baru" description="Minimal 8 karakter, berbeda dari password lama.">
                            <x-ui.input-password id="password_baru" name="password_baru" required minlength="8" autocomplete="new-password"
                                                 :aria-invalid="$errors->has('password_baru') ? 'true' : null" />
                        </x-ui.field>
                        <x-ui.field label="Ulangi password baru" for="password_baru_confirmation">
                            <x-ui.input-password id="password_baru_confirmation" name="password_baru_confirmation" required minlength="8" autocomplete="new-password" />
                        </x-ui.field>
                    </div>
                    <div class="flex justify-end">
                        <x-ui.button type="submit"><span class="material-symbols-outlined">lock_reset</span>Ubah Password</x-ui.button>
                    </div>
                </form>
            </x-ui.card>

        </div>
    </div>
</div>
@endsection
