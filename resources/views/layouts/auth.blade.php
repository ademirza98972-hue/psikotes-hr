<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $judulHalaman ?? 'Masuk' }} — Sistem Psikotes HR</title>
    <link rel="preload" href="/fonts/MaterialSymbolsOutlined.woff2" as="font" type="font/woff2" crossorigin>
    <style>html,body{background:#fafafa}</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>.material-symbols-outlined { font-variation-settings: 'wght' 300; }</style>
</head>
<body class="min-h-svh bg-[#fafafa] font-sans text-foreground antialiased">
@php
    // Portal asal halaman (peserta / admin): menentukan tujuan logo & tautan kembali. Kedua portal tidak saling menautkan.
    $portal = ($portal ?? request()->query('portal')) === 'admin' ? 'admin' : 'peserta';
    $ruteLogin = $portal === 'admin' ? 'login.admin' : 'login';
    $denganVisual = ($showVisual ?? true) && $portal === 'peserta';
    $flash = array_filter([
        'success'     => session('sukses'),
        'destructive' => session('error'),
    ]);
@endphp

@if ($denganVisual)
    <main class="grid min-h-svh lg:grid-cols-2">
        <section class="flex flex-col gap-6 bg-background p-6 md:p-10">
            <div class="flex flex-1 items-center justify-center">
                <div class="w-full max-w-sm">
                    <div class="mb-8">@include('layouts.partials.brand-auth')</div>
                    @foreach ($flash as $varian => $pesan)
                        <x-ui.alert :variant="$varian" :icon="$varian === 'success' ? 'check_circle' : 'error'" class="mb-6">{{ $pesan }}</x-ui.alert>
                    @endforeach
                    @yield('content')
                </div>
            </div>

            <p class="text-center text-xs text-muted-foreground">&copy; {{ date('Y') }} Jhonlin Group · Sistem Evaluasi Psikometri Internal</p>
        </section>

        <section class="relative hidden overflow-hidden bg-zinc-900 lg:block">
            <img src="{{ asset('images/kegiatan-perusahaan.jpg') }}" alt="" class="absolute inset-0 size-full object-cover">
            <div class="absolute inset-0 bg-linear-to-t from-zinc-950/95 via-zinc-950/60 to-zinc-950/10"></div>

            <div class="relative flex h-full flex-col justify-end gap-8 p-10 text-white xl:p-14">
                <span class="inline-flex w-fit items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-medium backdrop-blur-sm">
                    <span class="size-1.5 rounded-full bg-primary"></span>
                    Psikotes online · Departemen Human Capital
                </span>
                <div class="grid max-w-lg gap-3">
                    <h2 class="text-3xl font-semibold leading-tight tracking-tight xl:text-4xl">Psikotes untuk kandidat dan karyawan Jhonlin Group.</h2>
                    <p class="text-sm leading-relaxed text-white/75">Kerjakan tes yang dijadwalkan HR langsung dari browser, tanpa kertas.</p>
                </div>
                <ol class="grid max-w-lg gap-4 border-t border-white/15 pt-6 text-sm">
                    @foreach ([
                        ['login', 'Masuk dengan email atau ID karyawan dari HR.'],
                        ['menu_book', 'Baca panduan dan contoh soal sebelum tiap tes dimulai.'],
                        ['timer', 'Kerjakan sampai selesai di satu tempat yang tenang; waktu berjalan otomatis.'],
                    ] as $i => [$ikon, $teks])
                        <li class="flex items-start gap-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-white/10 ring-1 ring-white/20">
                                <span class="material-symbols-outlined text-[18px]">{{ $ikon }}</span>
                            </span>
                            <span class="pt-1.5 text-white/85">{{ $teks }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    </main>
@else
    <main class="flex min-h-svh flex-col items-center justify-center gap-6 p-4 sm:p-6 md:p-10">
        @include('layouts.partials.brand-auth')

        <x-ui.card class="w-full {{ $lebarKartu ?? 'max-w-md' }}">
            <div class="p-6 sm:p-8">
                @foreach ($flash as $varian => $pesan)
                    <x-ui.alert :variant="$varian" :icon="$varian === 'success' ? 'check_circle' : 'error'" class="mb-6">{{ $pesan }}</x-ui.alert>
                @endforeach
                @yield('content')
            </div>
        </x-ui.card>

        <p class="text-center text-xs text-muted-foreground">&copy; {{ date('Y') }} Jhonlin Group · Sistem Evaluasi Psikometri Internal</p>
    </main>
@endif
</body>
</html>
