@extends('layouts.peserta', ['judulHalaman' => 'Panduan IST — Subtes ' . $kodeSubtes, 'modeFokus' => true])

@php
$panduan = [
    'SE' => [
        'judul'   => 'SE — Melengkapi Kalimat',
        'icon'    => 'format_quote',
        'instruksi' => 'Setiap soal berupa kalimat yang belum selesai. Satu kata hilang di bagian akhir. Pilih <strong>satu kata</strong> dari 5 pilihan yang paling tepat melengkapi kalimat itu.',
        'catatan' => 'Pilih kata yang membuat kalimat paling logis dan bermakna.',
        'contoh'  => [
            [
                'soal'    => 'Seekor kuda mempunyai kesamaan terbanyak dengan seekor …',
                'pilihan' => ['kucing', 'bajing', 'keledai', 'lembu', 'anjing'],
                'kunci'   => 2,
                'alasan'  => 'Keledai paling mirip dengan kuda — sama-sama hewan tunggangan berbadan besar.',
            ],
            [
                'soal'    => 'Lawannya "harapan" ialah …',
                'pilihan' => ['duka', 'putus asa', 'sengsara', 'cinta', 'benci'],
                'kunci'   => 1,
                'alasan'  => 'Putus asa adalah lawan dari harapan.',
            ],
        ],
    ],
    'WA' => [
        'judul'   => 'WA — Pilihan Kata',
        'icon'    => 'search',
        'instruksi' => 'Diberikan 5 kata. Empat kata memiliki kesamaan tertentu, sedangkan satu kata <strong>tidak memiliki kesamaan</strong> dengan keempat lainnya. Temukan kata yang berbeda itu.',
        'catatan' => 'Fokus pada sifat atau kategori yang dimiliki 4 kata — yang tidak masuk kategori itu adalah jawabannya.',
        'contoh'  => [
            [
                'soal'    => '',
                'pilihan' => ['meja', 'kursi', 'burung', 'lemari', 'tempat tidur'],
                'kunci'   => 2,
                'alasan'  => 'Meja, kursi, lemari, tempat tidur adalah perabot rumah. Burung bukan perabot.',
            ],
            [
                'soal'    => '',
                'pilihan' => ['duduk', 'berbaring', 'berdiri', 'berjalan', 'berjongkok'],
                'kunci'   => 3,
                'alasan'  => 'Duduk, berbaring, berdiri, berjongkok adalah posisi diam. Berjalan adalah bergerak.',
            ],
        ],
    ],
    'AN' => [
        'judul'   => 'AN — Analogi Kata',
        'icon'    => 'compare_arrows',
        'instruksi' => 'Diberikan tiga kata dengan pola <strong>A : B = C : ?</strong>. Kata pertama dan kedua memiliki hubungan tertentu. Temukan kata keempat yang memiliki hubungan <strong>sama</strong> dengan kata ketiga.',
        'catatan' => 'Tentukan dulu jenis hubungan antara kata pertama dan kedua, lalu terapkan pada kata ketiga.',
        'contoh'  => [
            [
                'soal'    => 'Hutan : pohon = Tembok : ?',
                'pilihan' => ['batu bata', 'rumah', 'semen', 'putih', 'dinding'],
                'kunci'   => 0,
                'alasan'  => 'Hutan terdiri dari pohon, maka tembok terdiri dari batu bata.',
            ],
            [
                'soal'    => 'Gelap : terang = Basah : ?',
                'pilihan' => ['hujan', 'hari', 'lembab', 'angin', 'kering'],
                'kunci'   => 4,
                'alasan'  => 'Gelap adalah lawan terang, maka basah lawannya kering.',
            ],
        ],
    ],
    'GE' => [
        'judul'   => 'GE — Persamaan',
        'icon'    => 'join',
        'instruksi' => 'Diberikan dua kata. Ketik <strong>satu kata</strong> yang mencakup pengertian kedua kata tersebut.',
        'catatan' => 'Cari kata yang paling umum (superordinat) yang mencakup keduanya. Jawab singkat — satu kata.',
        'contoh'  => [
            [
                'soal'    => 'Ayam — Itik',
                'pilihan' => [],
                'kunci'   => -1,
                'alasan'  => 'Jawaban: <strong>Burung</strong> — ayam dan itik keduanya termasuk burung (unggas).',
            ],
            [
                'soal'    => 'Gaun — Celana',
                'pilihan' => [],
                'kunci'   => -1,
                'alasan'  => 'Jawaban: <strong>Pakaian</strong> — gaun dan celana keduanya adalah pakaian.',
            ],
        ],
    ],
    'RA' => [
        'judul'   => 'RA — Soal Hitung',
        'icon'    => 'calculate',
        'instruksi' => 'Soal hitungan berbentuk cerita. Hitung jawabannya, lalu <strong>ketik hasil akhirnya</strong> berupa angka.',
        'catatan' => 'Ketik angkanya saja, tanpa titik, koma, atau satuan (Rp, km, dan sebagainya).',
        'contoh'  => [
            [
                'soal'    => 'Sebatang pensil harganya Rp 25. Berapakah harga 3 batang?',
                'pilihan' => [],
                'kunci'   => -1,
                'alasan'  => 'Jawaban: <strong>75</strong>, ketik 75.',
            ],
            [
                'soal'    => 'Husin bersepeda 15 km dalam 1 jam. Berapa km dalam 4 jam?',
                'pilihan' => [],
                'kunci'   => -1,
                'alasan'  => 'Jawaban: <strong>60</strong>, ketik 60.',
            ],
        ],
    ],
    'ZR' => [
        'judul'   => 'ZR — Deret Angka',
        'icon'    => 'trending_up',
        'instruksi' => 'Setiap soal berupa deret angka yang mengikuti pola tertentu. Temukan <strong>angka berikutnya</strong> yang melanjutkan pola deret.',
        'catatan' => 'Pola bisa berupa penjumlahan, pengurangan, perkalian, pembagian, atau kombinasinya.',
        'contoh'  => [
            [
                'soal'    => '2  4  6  8  10  12  14  ?',
                'pilihan' => [],
                'kunci'   => -1,
                'alasan'  => 'Jawaban: <strong>16</strong> — setiap angka ditambah 2.',
            ],
            [
                'soal'    => '9  7  10  8  11  9  12  ?',
                'pilihan' => [],
                'kunci'   => -1,
                'alasan'  => 'Jawaban: <strong>10</strong> — bergantian dikurangi 2 lalu ditambah 3.',
            ],
        ],
    ],
    'FA' => [
        'judul'   => 'FA — Pilihan Gambar',
        'icon'    => 'shapes',
        'instruksi' => 'Setiap soal menampilkan beberapa <strong>potongan bentuk</strong>. Dari 5 pilihan, temukan bentuk utuh yang bisa dibentuk dengan menyusun semua potongan itu — tanpa sisa dan tanpa ruang kosong.',
        'catatan' => 'Potongan boleh diputar, tapi tidak boleh dibalik (mirror). Bayangkan potongan disusun dalam pikiran.',
        'contoh'  => [
            [
                'soal'    => null,
                'gambar'  => [['images/ist/contoh-fa.webp', 'Atas: bentuk pilihan a–e. Bawah: empat contoh soal berupa potongan bentuk.']],
                'pilihan' => [],
                'kunci'   => null,
                'alasan'  => 'Bila disusun, potongan contoh pertama membentuk <strong>a</strong> (lingkaran). Contoh kedua membentuk <strong>e</strong>, contoh ketiga <strong>b</strong>, dan contoh keempat <strong>d</strong>.',
            ],
        ],
    ],
    'WU' => [
        'judul'   => 'WU — Soal Kubus',
        'icon'    => 'view_in_ar',
        'instruksi' => 'Diberikan 5 kubus (a–e) dengan tanda berbeda di setiap sisi. Setiap soal menampilkan <strong>salah satu kubus</strong> dalam posisi berbeda. Tentukan kubus mana yang dimaksud.',
        'catatan' => 'Kubus bisa diputar atau digulingkan ke segala arah — perhatikan kombinasi tanda yang terlihat pada 3 sisi yang tampak.',
        'contoh'  => [
            [
                'soal'    => null,
                'gambar'  => [['images/ist/contoh-wu.webp', 'Atas: lima kubus pilihan a–e. Bawah: lima contoh soal, kubus dalam kedudukan berbeda.']],
                'pilihan' => [],
                'kunci'   => null,
                'alasan'  => 'Contoh pertama adalah kubus <strong>a</strong> yang digulingkan ke kiri lalu diputar ke kiri. Contoh kedua kubus <strong>e</strong>, ketiga kubus <strong>b</strong>, keempat kubus <strong>c</strong>, dan kelima kubus <strong>d</strong>.',
            ],
        ],
    ],
];


$d = $panduan[$kodeSubtes];
$judul = trim(preg_replace('/^[A-Z]{2}\s*—\s*/u', '', $d['judul']));
$menit = intdiv($durasiDetik, 60);
$detikSisa = $durasiDetik % 60;
$labelWaktu = $menit . ' menit' . ($detikSisa ? " {$detikSisa} detik" : '');
$posisi = array_search($kodeSubtes, $urutanSubtes, true);

// Bentuk jawaban mengikuti tipe_format soal di bank soal
$bentuk = match ($kodeSubtes) {
    'GE' => ['keyboard', 'Ketik satu kata'],
    'RA', 'ZR' => ['pin', 'Ketik jawaban berupa angka'],
    'FA', 'WU' => ['image', 'Pilih gambar a–e'],
    default => ['radio_button_checked', 'Pilih 1 dari 5 jawaban'],
};
$aturanBentuk = match ($kodeSubtes) {
    'GE' => ['keyboard', 'Satu kata saja', 'Ketik satu kata yang mencakup kedua kata, lalu tekan Selanjutnya.'],
    'RA' => ['pin', 'Angka saja', 'Kolom jawaban hanya menerima angka. Hitung dulu, lalu ketik hasil akhirnya.'],
    'ZR' => ['pin', 'Angka saja', 'Ketik satu angka yang melanjutkan deret.'],
    'FA', 'WU' => ['image', 'Klik gambar pilihan', 'Klik salah satu gambar pilihan a–e di bawah soal.'],
    default => ['keyboard', 'Klik atau tekan A–E', 'Klik salah satu pilihan, atau tekan huruf A–E di keyboard.'],
};
$aturan = [
    ['timer', "Waktu subtes {$labelWaktu}", 'Waktu mulai berjalan setelah tombol Mulai ditekan. Saat habis, subtes berakhir otomatis dan soal yang belum dijawab dianggap kosong.'],
    ['undo', 'Boleh pindah soal di subtes ini', 'Gunakan Sebelumnya atau daftar nomor untuk meninjau jawaban. Jawaban tersimpan saat pindah soal.'],
    ['block', 'Tidak bisa kembali ke subtes sebelumnya', 'Subtes yang sudah selesai tidak bisa dibuka lagi.'],
    ['checklist', 'Selesai lebih cepat?', "Tombol Selesaikan Subtes baru bisa dipakai setelah {$jumlahSoal} soal terjawab."],
    $aturanBentuk,
];
@endphp

@section('content')
<div class="mx-auto max-w-2xl space-y-5 pb-8">

    {{-- Urutan subtes --}}
    @if ($posisi !== false)
        <ol class="flex flex-wrap items-center gap-1.5" aria-label="Urutan subtes IST">
            @foreach ($urutanSubtes as $i => $kode)
                <li @class([
                    'flex h-7 min-w-10 items-center justify-center gap-1 rounded-md border px-2 font-mono text-xs font-semibold',
                    'border-primary bg-primary text-primary-foreground' => $i === $posisi,
                    'border-primary/30 bg-primary/10 text-primary' => $i < $posisi,
                    'border-border bg-card text-muted-foreground' => $i > $posisi,
                ]) @if ($i === $posisi) aria-current="step" @endif>
                    @if ($i < $posisi)<span class="material-symbols-outlined text-[14px]">check</span>@endif{{ $kode }}
                </li>
            @endforeach
        </ol>
    @endif

    <div class="space-y-2">
        <x-ui.badge variant="outline" class="font-mono">IST · Subtes {{ $posisi !== false ? ($posisi + 1) . ' dari ' . count($urutanSubtes) : $kodeSubtes }}</x-ui.badge>
        <h1 class="text-2xl font-semibold tracking-tight">{{ $kodeSubtes }} · {{ $judul }}</h1>
        <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted-foreground">
            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">format_list_numbered</span>{{ $jumlahSoal }} soal</span>
            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">timer</span>{{ $labelWaktu }}</span>
            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">{{ $bentuk[0] }}</span>{{ $bentuk[1] }}</span>
        </p>
    </div>

    {{-- CARA --}}
    <x-ui.card class="overflow-hidden">
        <div class="flex items-center gap-2 border-b border-border px-5 py-3">
            <span class="material-symbols-outlined text-[18px] text-brand-teal">{{ $d['icon'] }}</span>
            <h2 class="text-sm font-semibold">Cara Mengerjakan</h2>
        </div>
        <div class="space-y-4 p-5">
            <p class="text-sm leading-relaxed">{!! $d['instruksi'] !!}</p>
            @if ($d['catatan'])
                <x-ui.alert icon="lightbulb" title="Tips">{{ $d['catatan'] }}</x-ui.alert>
            @endif
        </div>
    </x-ui.card>

    {{-- CONTOH --}}
    @if (count($d['contoh']))
        <x-ui.card class="overflow-hidden">
            <div class="flex items-center gap-2 border-b border-border px-5 py-3">
                <span class="material-symbols-outlined text-[18px] text-brand-teal">school</span>
                <h2 class="text-sm font-semibold">Contoh</h2>
            </div>
            <div class="divide-y divide-border">
                @foreach ($d['contoh'] as $i => $contoh)
                    <div class="space-y-3 px-5 py-4">
                        <p class="text-xs font-medium text-muted-foreground">Contoh {{ $i + 1 }}</p>
                        @if ($contoh['soal'])
                            <p class="text-base font-medium {{ $kodeSubtes === 'ZR' ? 'font-mono tracking-widest' : '' }}">{{ $contoh['soal'] }}</p>
                        @endif
                        @foreach ($contoh['gambar'] ?? [] as [$src, $keterangan])
                            <figure class="space-y-1">
                                <img src="{{ asset($src) }}" alt="{{ $keterangan }}" class="w-full rounded-lg border border-border bg-white object-contain p-2">
                                <figcaption class="text-xs text-muted-foreground">{{ $keterangan }}</figcaption>
                            </figure>
                        @endforeach
                        @if (count($contoh['pilihan']))
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                @foreach ($contoh['pilihan'] as $j => $pil)
                                    <div @class([
                                        'flex items-center gap-3 rounded-lg border-2 px-3 py-2 text-sm',
                                        'border-primary bg-primary/10 font-medium' => $j === $contoh['kunci'],
                                        'border-border' => $j !== $contoh['kunci'],
                                    ])>
                                        <span @class([
                                            'flex size-7 shrink-0 items-center justify-center rounded-md border-2 text-xs font-bold',
                                            'border-primary bg-primary text-primary-foreground' => $j === $contoh['kunci'],
                                            'border-border text-muted-foreground' => $j !== $contoh['kunci'],
                                        ])>{{ chr(65 + $j) }}</span>
                                        {{ $pil }}
                                        @if ($j === $contoh['kunci'])<span class="material-symbols-outlined ml-auto text-[18px] text-primary">check_circle</span>@endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        <p class="flex items-start gap-2 rounded-lg bg-muted/50 px-3 py-2 text-sm text-muted-foreground">
                            <span class="material-symbols-outlined mt-0.5 text-[16px]">info</span><span>{!! $contoh['alasan'] !!}</span>
                        </p>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    {{-- ATURAN --}}
    <x-ui.card class="overflow-hidden">
        <div class="flex items-center gap-2 border-b border-border px-5 py-3">
            <span class="material-symbols-outlined text-[18px] text-brand-teal">rule</span>
            <h2 class="text-sm font-semibold">Aturan Subtes {{ $kodeSubtes }}</h2>
        </div>
        <ul class="divide-y divide-border">
            @foreach ($aturan as [$ikon, $judulAturan, $teks])
                <li class="flex gap-3 px-5 py-3.5">
                    <span class="material-symbols-outlined mt-0.5 text-[18px] text-muted-foreground">{{ $ikon }}</span>
                    <div class="min-w-0">
                        <p class="text-sm font-medium">{{ $judulAturan }}</p>
                        <p class="text-xs leading-relaxed text-muted-foreground">{{ $teks }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </x-ui.card>

    <form method="POST" action="{{ route('peserta.tes.panduan-ist-mulai', [$sesiId, $kodeSubtes]) }}" data-panduan-form class="space-y-2">
        @csrf
        <x-ui.button type="submit" size="lg" class="w-full">
            <span class="material-symbols-outlined">play_arrow</span>Mulai Subtes {{ $kodeSubtes }}
        </x-ui.button>
        <p class="text-center text-xs text-muted-foreground">Waktu {{ $labelWaktu }} mulai berjalan setelah tombol ini ditekan.</p>
    </form>

</div>
@include('peserta._monitor_tes')
@endsection
