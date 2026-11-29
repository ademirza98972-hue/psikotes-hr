{{--
    Ringkasan evaluasi (disusun otomatis dari skor peserta), kesimpulan HR, dan tanda tangan.
    Berbasis tabel agar tampil sama di layar, cetak browser, dan dompdf.
    Butuh: $hasilTes (ringkasan [bagian, sorotan, teks], rekomendasi_hr, catatan_hr, pemeriksa, tanggal_cetak), $tglId.
--}}
@php
    $_kotak = 'border:1px solid #000;padding:8px 10px;font-size:10.5px;line-height:1.65;text-align:justify;';
    $_judul = 'font-weight:700;font-size:11.5px;margin:16px 0 6px;letter-spacing:0.5px;text-transform:uppercase;';
@endphp

<div style="{{ $_judul }}">Ringkasan Evaluasi Psikologis</div>
<table style="width:100%;border-collapse:collapse;">
    <tr>
        <td style="{{ $_kotak }}">
            @forelse ($hasilTes['ringkasan'] ?? [] as $_r)
                <div style="margin-bottom:5px;"><strong>{{ $_r['bagian'] }}: {{ $_r['sorotan'] }}.</strong> {{ $_r['teks'] }}</div>
            @empty
                <span style="color:#888;">Belum ada skor yang dapat diringkas.</span>
            @endforelse
            <div style="margin-top:6px;font-size:8.5px;color:#777;font-style:italic;">
                Ringkasan disusun otomatis dari hasil tes. Kesimpulan akhir ditetapkan oleh psikolog / HR.
            </div>
        </td>
    </tr>
</table>

<div style="{{ $_judul }}">Kesimpulan dan Rekomendasi HR</div>
<table style="width:100%;border-collapse:collapse;">
    <tr>
        <td style="{{ $_kotak }}min-height:50px;">
            @php $_rek = daftar_rekomendasi()[$hasilTes['rekomendasi_hr'] ?? ''] ?? null; @endphp
            <div style="margin-bottom:6px;">
                Rekomendasi:
                @foreach (daftar_rekomendasi() as $_n => [$_label])
                    <span style="display:inline-block;margin-left:10px;{{ $_rek && $_rek[0] === $_label ? 'font-weight:700;' : 'color:#888;' }}">{!! $_rek && $_rek[0] === $_label ? '&#9745;' : '&#9744;' !!} {{ $_label }}</span>
                @endforeach
            </div>
            @if (!empty($hasilTes['catatan_hr']))
                {!! nl2br(e($hasilTes['catatan_hr'])) !!}
            @else
                <span style="color:#888;">Belum diisi. Tulis kesimpulan di bagian <em>Kesimpulan &amp; Rekomendasi</em> pada halaman hasil tes.</span>
            @endif
        </td>
    </tr>
</table>

<table style="width:100%;border-collapse:collapse;margin-top:22px;font-size:11px;">
    <tr>
        <td style="border:none;width:50%;padding:0;vertical-align:top;">
            Diperiksa oleh,
            <div style="height:48px;"></div>
            <div style="border-top:1px solid #000;width:170px;padding-top:2px;">{{ $hasilTes['pemeriksa'] ?? '' }}</div>
        </td>
        <td style="border:none;padding:0;vertical-align:top;text-align:right;">
            <div style="display:inline-block;text-align:left;">
                Banjarbaru, {{ $tglId($hasilTes['tanggal_cetak'] ?? now()->toDateString()) }}<br>Mengetahui,
                <div style="height:34px;"></div>
                <div style="border-top:1px solid #000;width:170px;padding-top:2px;">Psikolog / HR Manager</div>
            </div>
        </td>
    </tr>
</table>
