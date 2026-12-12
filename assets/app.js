/* Interaksi tampilan. Perhitungan MAUT tetap sepenuhnya di lib/maut.php. */
(() => {
    const format = (angka, desimal) => angka.toLocaleString('id-ID', {
        minimumFractionDigits: desimal, maximumFractionDigits: desimal,
    });

    // Menjalankan gerak(0..1) secara halus; langsung selesai bila pengguna memilih "kurangi gerakan"
    const animasikan = (durasi, gerak) => {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { gerak(1); return; }
        let mulai = null;
        const langkah = (waktu) => {
            mulai ??= waktu;
            const t = Math.min((waktu - mulai) / durasi, 1);
            gerak(1 - (1 - t) ** 3);
            if (t < 1) requestAnimationFrame(langkah);
        };
        requestAnimationFrame(langkah);
    };

    // Angka ringkasan pada dashboard menghitung naik
    document.querySelectorAll('[data-hitung]').forEach((el) => {
        const akhir = parseFloat(el.dataset.hitung);
        const desimal = Number(el.dataset.desimal || 0);
        animasikan(800, (p) => { el.textContent = format(akhir * p, desimal); });
    });

    // Tombol menampilkan tanda proses dan terkunci agar data tidak terkirim dua kali
    document.querySelectorAll('form[method="post"]').forEach((form) => {
        form.addEventListener('submit', () => {
            const tombol = form.querySelector('[type="submit"]');
            tombol.dataset.isi = tombol.innerHTML;
            tombol.disabled = true;
            tombol.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Memproses...';
        });
    });
    window.addEventListener('pageshow', (ev) => {
        if (!ev.persisted) return;
        document.querySelectorAll('[data-isi]').forEach((tombol) => {
            tombol.disabled = false;
            tombol.innerHTML = tombol.dataset.isi;
        });
    });

    // Warna dan skala mengikuti :root pada style.css
    const gaya = (nama) => getComputedStyle(document.documentElement).getPropertyValue(nama).trim();

    // Notifikasi di tengah layar setelah data berhasil disimpan; tertutup sendiri
    const notifikasi = document.getElementById('notifikasi');
    if (notifikasi) {
        Swal.fire({
            position: 'center', icon: 'success', title: 'Berhasil', text: notifikasi.dataset.pesan,
            confirmButtonText: 'Oke', confirmButtonColor: gaya('--utama'), timer: 4500, timerProgressBar: true,
        });
    }

    // Konfirmasi sebelum menghapus
    document.querySelectorAll('[data-hapus]').forEach((tautan) => {
        tautan.addEventListener('click', async (ev) => {
            ev.preventDefault();
            const jawab = await Swal.fire({
                icon: 'warning', title: 'Hapus data ini?', text: tautan.dataset.hapus,
                showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal',
                confirmButtonColor: '#dc2626', focusCancel: true, reverseButtons: true,
            });
            if (jawab.isConfirmed) window.location.href = tautan.href;
        });
    });

    // Indikator total bobot yang berubah langsung saat diketik
    const indikator = document.getElementById('indikator-bobot');
    if (indikator) {
        const isian = [...document.querySelectorAll('.isian-bobot')];
        const hitung = () => {
            const total = isian.reduce((jumlah, el) => jumlah + (parseFloat(el.value) || 0), 0);
            const selisih = total - 1;
            const pas = Math.abs(selisih) <= 0.0001;
            const desimal = Math.abs(total * 100 - Math.round(total * 100)) < 1e-6 ? 2 : 4;
            indikator.className = 'badge fs-6 ' + (pas ? 'text-bg-success' : 'text-bg-danger');
            indikator.textContent = format(total, desimal);
            document.getElementById('keterangan-bobot').textContent = pas
                ? 'Total bobot sudah tepat 1,00.'
                : (selisih < 0 ? 'Masih kurang ' : 'Kelebihan ') + format(Math.abs(selisih), desimal) + ' dari 1,00.';
        };
        isian.forEach((el) => el.addEventListener('input', hitung));
        hitung();
    }

    // Pencarian karyawan
    const cari = document.getElementById('cari-karyawan');
    if (cari) {
        const baris = [...document.querySelectorAll('[data-baris-karyawan]')];
        cari.addEventListener('input', () => {
            const kunci = cari.value.trim().toLowerCase();
            let tampil = 0;
            baris.forEach((tr) => {
                const teks = tr.dataset.kode + ' ' + tr.querySelector('input').value;
                const cocok = teks.toLowerCase().includes(kunci);
                tr.hidden = !cocok;
                if (cocok) tampil++;
            });
            document.getElementById('cari-kosong').hidden = tampil > 0;
        });
    }

    // Tandai nilai yang belum diisi (masih 0)
    const isianNilai = [...document.querySelectorAll('.isian-nilai')];
    if (isianNilai.length) {
        const info = document.getElementById('info-kosong');
        const periksa = () => {
            let kosong = 0;
            isianNilai.forEach((el) => {
                const nol = !(parseFloat(el.value) > 0);
                el.classList.toggle('kosong', nol);
                if (nol) kosong++;
            });
            info.hidden = kosong === 0;
            info.querySelector('span').textContent = kosong + ' nilai masih 0. Lengkapi dahulu karena angka 0 ikut dihitung.';
        };
        isianNilai.forEach((el) => el.addEventListener('input', periksa));
        periksa();
    }

    // Tombol lihat / sembunyikan password
    const lihat = document.getElementById('lihat-password');
    if (lihat) {
        lihat.addEventListener('click', () => {
            const isian = document.getElementById('password');
            const buka = isian.type === 'password';
            isian.type = buka ? 'text' : 'password';
            lihat.setAttribute('aria-label', buka ? 'Sembunyikan password' : 'Lihat password');
            lihat.querySelector('i').className = buka ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    }

    // Grafik batang nilai utilitas, sudah terurut dari server
    const kanvas = document.getElementById('grafik-peringkat');
    if (kanvas) {
        const data = JSON.parse(kanvas.dataset.hasil);
        kanvas.parentElement.style.height = data.length * 34 + 40 + 'px';
        const labelNilai = {
            id: 'labelNilai',
            afterDatasetsDraw(chart) {
                const { ctx } = chart;
                ctx.save();
                ctx.font = '600 12px "Segoe UI", sans-serif';
                ctx.fillStyle = '#1f2937';
                ctx.textBaseline = 'middle';
                chart.getDatasetMeta(0).data.forEach((batang, i) => {
                    ctx.fillText(format(chart.data.datasets[0].data[i], 4), batang.x + 8, batang.y);
                });
                ctx.restore();
            },
        };
        const grafik = new Chart(kanvas, {
            type: 'bar',
            data: {
                labels: data.map((d) => d.nama + ' (' + d.kode + ')'),
                datasets: [{
                    data: data.map(() => 0),
                    backgroundColor: data.map((d) => (d.peringkat === 1 ? gaya('--juara') : gaya('--utama'))),
                    borderRadius: 4, maxBarThickness: 18,
                }],
            },
            options: {
                devicePixelRatio: window.devicePixelRatio * (parseFloat(gaya('--skala')) || 1), // tetap tajam saat diskalakan
                indexAxis: 'y', responsive: true, maintainAspectRatio: false, animation: false,
                layout: { padding: { right: 56 } },
                interaction: { mode: 'index', axis: 'y', intersect: false },
                scales: {
                    x: { beginAtZero: true, suggestedMax: Math.max(1, ...data.map((d) => d.total)), grid: { color: '#eef0f4' }, border: { display: false },
                         ticks: { color: '#5b6475', callback: (v) => format(v, 1) } },
                    y: { grid: { display: false }, border: { color: '#d1d5db' }, ticks: {
                        color: '#1f2937', autoSkip: false,
                        // Di layar sempit cukup tampilkan kode; nama lengkap ada pada tooltip dan tabel
                        callback(_, i) { return this.chart.width < 420 ? data[i].kode : this.getLabelForValue(i); },
                    } },
                },
                plugins: {
                    legend: { display: false },
                    tooltip: { displayColors: false, callbacks: {
                        label: (c) => 'Nilai utilitas: ' + format(data[c.dataIndex].total, 4),
                        afterLabel: (c) => 'Peringkat: ' + data[c.dataIndex].peringkat,
                    } },
                },
            },
            plugins: [labelNilai],
        });
        // Batang memanjang dari nol sampai nilai sebenarnya
        animasikan(1000, (p) => {
            grafik.data.datasets[0].data = data.map((d) => d.total * p);
            grafik.update('none');
        });
    }
})();
