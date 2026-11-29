<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') — Sistem Psikotes HR</title>
    {{-- Gaya inline: halaman error harus tetap tampil walau aset build/DB bermasalah --}}
    <style>
        @font-face { font-family: Inter; src: url('/fonts/Inter-latin.woff2') format('woff2'); font-weight: 100 900; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 16px;
               background: #fafafa; color: #18181b; font-family: Inter, system-ui, sans-serif; }
        .kartu { width: 100%; max-width: 440px; background: #fff; border: 1px solid #e4e4e7; border-radius: 12px; padding: 32px; text-align: center; }
        img { height: 56px; }
        .kode { margin: 20px 0 4px; font-size: 13px; font-weight: 600; color: #00843D; letter-spacing: .08em; }
        h1 { margin: 0 0 8px; font-size: 22px; font-weight: 600; }
        p { margin: 0; font-size: 14px; line-height: 1.6; color: #71717a; }
        .aksi { margin-top: 24px; display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; }
        a, button { font: inherit; font-size: 14px; font-weight: 600; border-radius: 8px; padding: 9px 16px; cursor: pointer; text-decoration: none; }
        .utama { background: #00843D; color: #fff; border: 1px solid #00843D; }
        .kedua { background: #fff; color: #18181b; border: 1px solid #e4e4e7; }
    </style>
</head>
<body>
    <main class="kartu">
        <img src="/images/logo.png" alt="Jhonlin Group">
        <div class="kode">@yield('kode')</div>
        <h1>@yield('judul')</h1>
        <p>@yield('pesan')</p>
        <div class="aksi">
            <button type="button" class="kedua" onclick="history.length > 1 ? history.back() : location.assign('/')">Kembali</button>
            <a class="utama" href="@yield('tujuan', '/')">@yield('label_tujuan', 'Ke halaman utama')</a>
        </div>
    </main>
</body>
</html>
