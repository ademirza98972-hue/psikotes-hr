@extends('layouts.peserta', ['judulHalaman' => 'Pengerjaan Kraepelin', 'modeFokus' => true])

@section('content')
{{-- State kolom aktif. submit AJAX membaca elemen ini dari respons untuk mengganti kolom tanpa reload. --}}
<div id="k-state" hidden
     data-angka='@json($angka)'
     data-kolom-ke="{{ $kolomAktif['nomor'] }}"
     data-kolom-selesai="{{ $kolomSelesai }}"
     data-total-kolom="{{ $totalKolom }}"
     data-per-kolom="{{ $adaTimerPerKolom ? '1' : '0' }}"
     data-detik-per-kolom="{{ $detikPerKolom ?? 60 }}"
     data-sisa-per="{{ $sisaDetikPerKolom ?? $detikPerKolom }}"
     data-sisa-total="{{ $sisaDetikKeseluruhan ?? 0 }}"
     data-kolom-berikut="{{ $kolomBerikut['nomor'] ?? '' }}"
     data-angka-berikut='@json($kolomBerikut['angka'] ?? null)'></div>

<div class="mx-auto grid max-w-5xl grid-cols-1 items-start gap-5 pb-64 lg:grid-cols-[minmax(0,1fr)_17rem] lg:pb-0">

    <div class="min-w-0 space-y-4">
        {{-- STATUS --}}
        <div class="overflow-hidden rounded-xl border border-border bg-card shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 px-4 py-3 sm:px-5">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <x-ui.badge variant="outline" class="font-mono">{{ $kodeGrid ?? 'KRP' }}</x-ui.badge>
                        <p class="truncate text-sm font-semibold">Tes Kraepelin</p>
                    </div>
                    <p class="mt-1 text-xs text-muted-foreground">
                        <span id="k-label-kolom">Kolom {{ $kolomSelesai + 1 }} dari {{ $totalKolom }}</span>
                        @if ($adaTimerPerKolom) · sisa total <span id="k-total" class="font-mono tabular-nums">--:--</span> @endif
                    </p>
                </div>
                <div id="k-pil-waktu" role="timer" class="flex items-center gap-2.5 rounded-lg border border-border bg-muted/50 px-3 py-1.5 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">timer</span>
                    <div class="leading-none">
                        <p class="text-[10px] font-medium uppercase tracking-wider opacity-70">{{ $adaTimerPerKolom ? 'Waktu kolom ini' : 'Sisa waktu' }}</p>
                        <p id="k-waktu" class="mt-1 font-mono text-lg font-semibold tabular-nums">--:--</p>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-3 border-t border-border px-4 py-2.5 sm:px-5">
                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-muted">
                    <div id="k-progres" class="h-full rounded-full bg-primary transition-all duration-300" style="width: {{ $totalKolom ? round($kolomSelesai / $totalKolom * 100) : 0 }}%"></div>
                </div>
                <p class="shrink-0 text-xs tabular-nums text-muted-foreground"><span id="k-selesai" class="font-semibold text-foreground">{{ $kolomSelesai }}</span> / {{ $totalKolom }} kolom</p>
            </div>
            @if ($adaTimerPerKolom)
                <div class="h-1 bg-muted"><div id="k-bar-kolom" class="h-full bg-primary transition-[width] duration-1000 ease-linear" style="width:100%"></div></div>
            @endif
        </div>

        {{-- KOLOM ANGKA --}}
        <div class="overflow-hidden rounded-xl border border-border bg-card shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-2.5 text-xs text-muted-foreground">
                <span class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px]">arrow_upward</span>Kerjakan dari bawah ke atas</span>
                <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm border-2 border-amber-400 bg-amber-100"></span>Pasangan aktif</span>
            </div>
            <div id="grid-area" class="relative h-[calc(100vh-27rem)] min-h-64 select-none overflow-y-auto lg:h-[calc(100vh-17rem)]">
                <div id="k-kolom" class="relative mx-auto my-6" aria-live="polite"></div>
            </div>
        </div>
    </div>

    {{-- NUMPAD: kanan di desktop, menempel di bawah pada layar kecil --}}
    <aside class="fixed inset-x-0 bottom-0 z-30 border-t border-border bg-card p-3 shadow-[0_-4px_16px_rgb(0_0_0/0.06)] lg:sticky lg:top-0 lg:z-auto lg:rounded-xl lg:border lg:p-4 lg:shadow-sm">
        <p class="mb-3 hidden text-sm font-semibold lg:block">Ketik jawaban</p>
        <div id="k-numpad" class="mx-auto grid max-w-72 grid-cols-3 gap-2">
            @foreach ([7, 8, 9, 4, 5, 6, 1, 2, 3] as $d)
                <button type="button" data-digit="{{ $d }}" class="h-12 rounded-lg border border-border bg-background text-xl font-semibold tabular-nums shadow-xs transition active:scale-95 active:bg-accent lg:h-14">{{ $d }}</button>
            @endforeach
            <button type="button" data-hapus @disabled($adaTimerPerKolom) title="{{ $adaTimerPerKolom ? 'Tidak bisa menghapus saat waktu per kolom berjalan' : 'Hapus jawaban terakhir' }}"
                    class="flex h-12 items-center justify-center rounded-lg border border-border bg-muted text-muted-foreground transition active:scale-95 disabled:opacity-40 lg:h-14">
                <span class="material-symbols-outlined">backspace</span><span class="sr-only">Hapus</span>
            </button>
            <button type="button" data-digit="0" class="col-span-2 h-12 rounded-lg border border-border bg-background text-xl font-semibold tabular-nums shadow-xs transition active:scale-95 active:bg-accent lg:h-14">0</button>
        </div>
        <p class="mt-3 hidden text-center text-xs text-muted-foreground lg:block">
            Bisa juga memakai tombol angka di keyboard{{ $adaTimerPerKolom ? '' : ' dan Backspace' }}.
        </p>
    </aside>
</div>

{{-- FORM TERSEMBUNYI --}}
<form method="POST" action="{{ route('peserta.tes.simpanKolomGrid', $sesiId) }}" id="form-kraepelin" hidden>
    @csrf
    <input type="hidden" name="alat_tes_id" value="{{ $alatTesId }}">
    <input type="hidden" name="kolom_ke" value="{{ $kolomAktif['nomor'] }}">
</form>

<script>
(function () {
    // Halaman ini bisa dimuat lewat body-swap (tetap layar penuh), jadi bersihkan instance lama dulu
    if (window._kraepelinTeardown) window._kraepelinTeardown();

    var TINGGI = 48, JARAK = 8;
    var state = document.getElementById('k-state');
    var form = document.getElementById('form-kraepelin');
    var area = document.getElementById('grid-area');
    var wadah = document.getElementById('k-kolom');
    var adaTimerPerKolom = state.dataset.perKolom === '1';
    var detikPerKolom = parseInt(state.dataset.detikPerKolom, 10);

    var angka, idx, kolomKe, selesai, totalKolom, sisaPer, sisaTotal, interval = null;
    // Kolom berganti di browser tanpa menunggu server; jawaban kolom lama dikirim lewat antrean berurutan.
    // Selama itu ketikan tetap diterima (dulu dibuang ~1 detik setiap ganti kolom).
    var berikut = null, antrean = Promise.resolve(), tertunda = 0, menunggu = false, urlSelesai = null;

    // Kelas dasar + kelas status, diganti utuh setiap kali status berubah
    var KELAS_ANGKA = 'absolute left-0 flex size-12 items-center justify-center rounded-lg border-2 text-2xl font-bold tabular-nums transition-colors duration-100 ';
    var KELAS_HASIL = 'absolute flex h-7 min-w-7 items-center justify-center rounded-md px-1 text-base font-bold tabular-nums transition-colors duration-100 ';
    var KELAS_PIL = 'flex items-center gap-2.5 rounded-lg border px-3 py-1.5 transition-colors ';
    var KELAS_BAR = 'h-full transition-[width] duration-1000 ease-linear ';

    function dua(n) { return String(Math.max(0, n)).padStart(2, '0'); }
    function mmss(s) { return dua(Math.floor(s / 60)) + ':' + dua(s % 60); }

    function bacaBerikut(st) {
        berikut = st.dataset.kolomBerikut ? { kolom: st.dataset.kolomBerikut, angka: JSON.parse(st.dataset.angkaBerikut) } : null;
    }

    function tampilkanKolom(angkaBaru, kolomBaru) {
        angka = angkaBaru;
        kolomKe = String(kolomBaru);
        idx = 0;

        form.querySelector('[name=kolom_ke]').value = kolomKe;
        form.querySelectorAll('[name^="jawaban["]').forEach(function (el) { el.remove(); });
        // angka tidak dikirim: server menilai dari soal di DB
        for (var i = 0; i < angka.length - 1; i++) {
            form.insertAdjacentHTML('beforeend', '<input type="hidden" name="jawaban[' + i + ']" id="jawaban-' + i + '" value="">');
        }

        document.getElementById('k-label-kolom').textContent = 'Kolom ' + Math.min(selesai + 1, totalKolom) + ' dari ' + totalKolom;
        document.getElementById('k-selesai').textContent = selesai;
        document.getElementById('k-progres').style.width = (totalKolom ? Math.round(selesai / totalKolom * 100) : 0) + '%';

        gambar();
        tandai();
        tampilWaktu();
        setTimeout(gulir, 30);
    }

    function muatDariServer(st) {
        selesai = parseInt(st.dataset.kolomSelesai, 10);
        totalKolom = parseInt(st.dataset.totalKolom, 10);
        sisaPer = parseInt(st.dataset.sisaPer, 10);
        sisaTotal = parseInt(st.dataset.sisaTotal, 10);
        bacaBerikut(st);
        tampilkanKolom(JSON.parse(st.dataset.angka), st.dataset.kolomKe);
    }

    // Kolom digambar dari atas: angka terakhir di atas, angka[0] paling bawah.
    // Jawaban pasangan i (angka[i] + angka[i+1]) ditaruh di samping kanan, di antara kedua angka.
    function gambar() {
        var n = angka.length, html = '';
        for (var r = 0; r < n; r++) {
            var i = n - 1 - r;
            html += '<div id="cell-' + i + '" class="' + KELAS_ANGKA + '" style="top:' + (r * (TINGGI + JARAK)) + 'px">' + angka[i] + '</div>';
        }
        for (var p = 0; p < n - 1; p++) {
            var atas = (n - 1 - p) * (TINGGI + JARAK) - JARAK / 2 - 14;
            html += '<span id="hasil-' + p + '" class="' + KELAS_HASIL + '" style="left:' + (TINGGI + 12) + 'px;top:' + atas + 'px"></span>';
        }
        wadah.style.width = (TINGGI + 12 + 28) + 'px';
        wadah.style.height = (n * (TINGGI + JARAK) - JARAK) + 'px';
        wadah.innerHTML = html;
    }

    function tandai() {
        var n = angka.length;
        for (var i = 0; i < n; i++) {
            var sel = document.getElementById('cell-' + i);
            var aktif = i === idx || i === idx + 1;
            sel.className = KELAS_ANGKA + (aktif
                ? 'border-amber-400 bg-amber-100 text-amber-900'
                : (i < idx ? 'border-transparent bg-muted/60 text-muted-foreground' : 'border-border bg-card text-foreground'));
        }
        for (var p = 0; p < n - 1; p++) {
            var h = document.getElementById('hasil-' + p);
            var nilai = document.getElementById('jawaban-' + p).value;
            h.textContent = p < idx ? nilai : (p === idx ? '?' : '');
            h.className = KELAS_HASIL + (p < idx
                ? 'bg-muted text-foreground'
                : (p === idx ? 'border-2 border-dashed border-amber-400 text-amber-600' : 'text-transparent'));
        }
    }

    function gulir() {
        var sel = document.getElementById('cell-' + idx);
        if (!sel) return;
        var y = wadah.offsetTop + sel.offsetTop - area.clientHeight / 2;
        area.scrollTo({ top: Math.max(0, y), behavior: 'smooth' });
    }

    function tampilWaktu() {
        var utama = adaTimerPerKolom ? sisaPer : sisaTotal;
        document.getElementById('k-waktu').textContent = mmss(utama);
        var total = document.getElementById('k-total');
        if (total) total.textContent = mmss(sisaTotal);
        var bar = document.getElementById('k-bar-kolom');
        if (bar) {
            bar.style.width = (sisaPer / detikPerKolom * 100) + '%';
            bar.className = KELAS_BAR + (sisaPer <= 5 ? 'bg-red-500' : 'bg-primary');
        }
        var batasKuning = adaTimerPerKolom ? 5 : 300, batasMerah = adaTimerPerKolom ? 3 : 60;
        var pil = document.getElementById('k-pil-waktu');
        pil.className = KELAS_PIL + (utama <= batasMerah
            ? 'border-red-200 bg-red-50 text-red-700'
            : (utama <= batasKuning ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-border bg-muted/50 text-foreground'));
    }

    function jalankanTimer() {
        clearInterval(interval);
        interval = setInterval(function () {
            sisaPer--; sisaTotal--;
            tampilWaktu();
            if (sisaTotal <= 0) { berikut = null; akhiriKolom(); }
            else if (adaTimerPerKolom && sisaPer <= 0) akhiriKolom();
        }, 1000);
    }

    function ketik(d) {
        if (menunggu || idx >= angka.length - 1) return;
        document.getElementById('jawaban-' + idx).value = d;
        idx++;
        tandai();
        if (idx >= angka.length - 1) { akhiriKolom(); return; }
        gulir();
    }

    function hapus() {
        if (adaTimerPerKolom || menunggu || idx <= 0) return;
        idx--;
        document.getElementById('jawaban-' + idx).value = '';
        tandai();
        gulir();
    }

    // Tutup kolom aktif: simpan jawabannya di latar belakang, lalu langsung tampilkan kolom berikutnya
    function akhiriKolom() {
        if (menunggu) return;
        antre(new FormData(form));
        selesai++;
        if (berikut) {
            var lanjut = berikut;
            berikut = null; // diisi lagi dari respons simpan
            sisaPer = detikPerKolom;
            tampilkanKolom(lanjut.angka, lanjut.kolom);
        } else {
            // Kolom terakhir (atau waktu total habis): tunggu semua simpanan selesai, lalu ke halaman selesai
            menunggu = true;
            clearInterval(interval);
            document.getElementById('k-label-kolom').textContent = 'Menyimpan jawaban…';
            if (urlSelesai && tertunda === 0) window.location.href = urlSelesai;
        }
    }

    function kirimSekali(fd) {
        return fetch(form.action, { method: 'POST', body: fd, credentials: 'same-origin', redirect: 'follow' })
            .then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.text().then(function (html) { return { html: html, url: res.url }; });
            });
    }

    function kirimDenganUlang(fd, sisaCoba) {
        return kirimSekali(fd).catch(function (err) {
            if (sisaCoba <= 0) throw err;
            return new Promise(function (r) { setTimeout(r, 800); }).then(function () { return kirimDenganUlang(fd, sisaCoba - 1); });
        });
    }

    function antre(fd) {
        tertunda++;
        antrean = antrean.then(function () {
            return kirimDenganUlang(fd, 3).then(function (data) {
                tertunda--;
                var st = new DOMParser().parseFromString(data.html, 'text/html').getElementById('k-state');
                if (!st) { // server: semua kolom selesai
                    urlSelesai = data.url;
                    if (tertunda === 0) window.location.href = data.url;
                    return;
                }
                sisaTotal = Math.min(sisaTotal, parseInt(st.dataset.sisaTotal, 10));
                if (tertunda > 0) return; // masih ada simpanan lain di antrean
                if (st.dataset.kolomKe === kolomKe) {
                    bacaBerikut(st);
                } else {
                    // Server menunjuk kolom lain (mis. kolom dilewati karena waktunya habis): ikuti server
                    menunggu = false;
                    muatDariServer(st);
                    jalankanTimer();
                }
                if (window._monitorResetNav) window._monitorResetNav();
            });
        }).catch(function () {
            // Server tak terjangkau setelah 3x coba: kirim biasa agar jawaban tidak hilang
            var f = document.createElement('form');
            f.method = 'POST'; f.action = form.action;
            fd.forEach(function (v, k) { f.insertAdjacentHTML('beforeend', '<input type="hidden">'); var inp = f.lastChild; inp.name = k; inp.value = v; });
            document.body.appendChild(f);
            f.submit();
        });
    }

    var kodeAngka = { Numpad0: 0, Numpad1: 1, Numpad2: 2, Numpad3: 3, Numpad4: 4, Numpad5: 5, Numpad6: 6, Numpad7: 7, Numpad8: 8, Numpad9: 9,
                      Digit0: 0, Digit1: 1, Digit2: 2, Digit3: 3, Digit4: 4, Digit5: 5, Digit6: 6, Digit7: 7, Digit8: 8, Digit9: 9 };
    function onKey(e) {
        if (e.ctrlKey || e.metaKey || e.altKey) return;
        if (e.code in kodeAngka) { e.preventDefault(); ketik(kodeAngka[e.code]); }
        else if (e.code === 'Backspace' || e.code === 'NumpadDecimal') { e.preventDefault(); hapus(); }
    }
    function onNumpad(e) {
        var b = e.target.closest('#k-numpad button');
        if (!b || b.disabled) return;
        if (b.hasAttribute('data-hapus')) hapus(); else ketik(parseInt(b.dataset.digit, 10));
    }

    document.addEventListener('keydown', onKey);
    document.addEventListener('click', onNumpad);
    window._kraepelinTeardown = function () {
        clearInterval(interval);
        document.removeEventListener('keydown', onKey);
        document.removeEventListener('click', onNumpad);
        window._kraepelinTeardown = null;
    };

    muatDariServer(state);
    jalankanTimer();
})();
</script>

@include('peserta._monitor_tes')
@endsection
