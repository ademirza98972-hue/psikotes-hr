@php
    $u = auth()->user();
    // Satu kueri izin per halaman (hasIzin() menembak DB setiap dipanggil)
    $izinSaya = $u?->peran?->izin()->pluck('kode_izin') ?? collect();
    $boleh = fn (array $izin) => $izinSaya->intersect($izin)->isNotEmpty();

    // Angka di samping menu. 'perhatian' = ada yang perlu ditindak; 'netral' = sekadar info
    $lencana = [];
    if ($boleh(['pengguna.verifikasi'])) {
        $lencana['admin.data-kandidat.index'] = [\App\Models\User::where('tipe_akun', 'kandidat')->where('status', 'menunggu_verifikasi')->count(), 'perhatian', 'menunggu verifikasi'];
    }
    if ($boleh(['data_terhapus.kelola'])) {
        $lencana['admin.data-terhapus.index'] = [
            \App\Models\User::whereIn('tipe_akun', ['karyawan', 'kandidat'])->onlyTrashed()->count()
            + \App\Models\User::where('tipe_akun', 'custom')->onlyTrashed()
                ->whereHas('peran', fn ($q) => $q->whereNotIn('nama_peran', ['Kandidat', 'Karyawan']))->count()
            + \App\Models\DataKaryawan::onlyTrashed()->count()
            + \App\Models\Departemen::onlyTrashed()->count()
            + \App\Models\Posisi::onlyTrashed()->count()
            + \App\Models\Peran::onlyTrashed()->count()
            + \App\Models\AlatTes::onlyTrashed()->count(),
            'netral', 'data terhapus',
        ];
    }

    // [rute, polaAktif, ikon, label, izin (salah satu cukup)] — dikelompokkan per alur kerja
    $semuaMenu = [
        'Ringkasan' => [
            ['admin.dashboard', 'admin.dashboard', 'space_dashboard', 'Dashboard', ['dashboard.lihat']],
        ],
        'Peserta' => [
            ['admin.akun-karyawan.index', 'admin.akun-karyawan.*', 'badge', 'Akun Karyawan', ['pengguna.lihat']],
            ['admin.data-kandidat.index', 'admin.data-kandidat.*', 'person_search', 'Akun Kandidat', ['pengguna.lihat']],
        ],
        'Tes & Asesmen' => [
            ['admin.alat-tes.index', 'admin.alat-tes.*', 'quiz', 'Alat Tes', ['soal.lihat', 'kategori_tes.kelola']],
            ['admin.bank-soal.index', 'admin.bank-soal.*', 'format_list_numbered', 'Bank Soal', ['soal.lihat', 'kategori_tes.kelola']],
            ['admin.penjadwalan-tes.index', 'admin.penjadwalan-tes.*', 'calendar_month', 'Penjadwalan Tes', ['soal.lihat', 'kategori_tes.kelola']],
            ['admin.hasil-tes.index', 'admin.hasil-tes.*', 'analytics', 'Hasil Tes', ['hasil_tes.lihat']],
        ],
        'Organisasi' => [
            ['admin.departemen.index', 'admin.departemen.*', 'apartment', 'Departemen', ['departemen.kelola']],
            ['admin.posisi.index', 'admin.posisi.*', 'work', 'Posisi', ['posisi.kelola']],
        ],
        'Akses & Sistem' => [
            ['admin.pengguna-admin.index', 'admin.pengguna-admin.*', 'manage_accounts', 'Admin & Staff', ['pengguna_admin.kelola']],
            ['admin.peran.index', 'admin.peran.*', 'admin_panel_settings', 'Peran & Izin', ['peran.kelola']],
            ['admin.data-terhapus.index', 'admin.data-terhapus.*', 'delete_sweep', 'Data Terhapus', ['data_terhapus.kelola']],
        ],
    ];

    $menu = collect($semuaMenu)->map(fn ($items) => collect($items)
        ->filter(fn ($i) => $boleh($i[4]))
        ->map(fn ($i) => [$i[0], $i[1], $i[2], $i[3], ...($lencana[$i[0]] ?? [0])])
        ->values()->all()
    )->filter()->all();
@endphp

@extends('layouts.panel', ['menu' => $menu, 'beranda' => 'admin.dashboard', 'subjudul' => 'Panel Admin'])
