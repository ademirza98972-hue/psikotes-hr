{{-- Pindah ke halaman tes tanpa navigasi penuh agar mode layar penuh tidak lepas.
     Browser hanya mengizinkan requestFullscreen() dari klik, dan layar penuh berakhir saat dokumen berganti,
     jadi pemanggil masuk layar penuh lebih dulu lalu body ditukar dengan hasil fetch. --}}
<script>
window.tukarHalamanTes = window.tukarHalamanTes || function (permintaan, cadangan) {
    return permintaan
        .then(function (res) {
            return res.text().then(function (html) { return { html: html, url: res.url }; });
        })
        .then(function (data) {
            var doc = new DOMParser().parseFromString(data.html, 'text/html');

            // Hanya halaman tes berlayout panel yang ditukar di tempat. Selain itu (Kraepelin standalone,
            // atau dialihkan ke dashboard/profil karena syarat belum lengkap) pakai navigasi biasa.
            var halamanTes = new URL(data.url).pathname.indexOf('/peserta/tes/') === 0
                && doc.body.querySelector('[x-data], #soal-main, aside');
            if (!halamanTes) {
                if (new URL(data.url).pathname.indexOf('/peserta/tes/') !== 0) sessionStorage.removeItem('tes_auto_enter');
                window.location.href = data.url;
                return;
            }

            history.pushState({}, doc.title || '', data.url);
            document.title = doc.title || '';
            document.body.innerHTML = doc.body.innerHTML;

            // Jalankan ulang script inline di body baru (termasuk _monitor_tes)
            Array.from(document.body.querySelectorAll('script')).forEach(function (s) {
                var ns = document.createElement('script');
                if (s.src) { ns.src = s.src; ns.async = false; } else { ns.textContent = s.textContent; }
                s.parentNode.replaceChild(ns, s);
            });

            if (window.Alpine) Alpine.initTree(document.body);
        })
        .catch(cadangan);
};
</script>
