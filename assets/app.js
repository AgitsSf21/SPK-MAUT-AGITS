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

    const konfirmasiHapus = async (judul, teks) => (await Swal.fire({
        icon: 'warning', title: judul, text: teks,
        showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal',
        confirmButtonColor: '#dc2626', focusCancel: true, reverseButtons: true,
    })).isConfirmed;

    // Kelola Admin: konfirmasi sebelum akun dihapus
    document.querySelectorAll('form[data-konfirmasi]').forEach((form) => {
        form.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            if (await konfirmasiHapus('Hapus akun ini?', form.dataset.konfirmasi)) form.submit();
        });
    });

    // Mode lihat / mode edit: tabel terkunci sampai tombol Edit diklik, lalu tombol Simpan dan Batal muncul
    const berubah = (el) => (el.tagName === 'SELECT'
        ? [...el.options].some((o) => o.selected !== o.defaultSelected)
        : el.value !== el.defaultValue);
    let adaPerubahan = () => false;
    let sedangKirim = false;
    document.querySelectorAll('[data-edit]').forEach((wadah) => {
        const form = wadah.querySelector('form');
        const isian = [...form.querySelectorAll('input:not([type=hidden]), select')];
        const info = wadah.querySelector('.info-ubah');
        const sedangEdit = () => wadah.classList.contains('sedang-edit');
        const kunci = (baca) => {
            wadah.classList.toggle('sedang-edit', !baca);
            form.classList.toggle('mode-baca', baca);
            isian.forEach((el) => { if (el.tagName === 'SELECT') el.disabled = baca; else el.readOnly = baca; });
        };
        // Menandai kolom yang berbeda dari data tersimpan dan menghitung jumlahnya
        const hitungUbah = () => {
            let jumlah = 0;
            isian.forEach((el) => {
                const beda = berubah(el);
                el.classList.toggle('berubah', beda);
                if (beda) jumlah++;
            });
            info.textContent = jumlah ? jumlah + ' perubahan belum disimpan' : 'Belum ada perubahan';
            info.classList.toggle('ada', jumlah > 0);
            return jumlah;
        };
        isian.forEach((el) => el.addEventListener('input', hitungUbah));

        wadah.querySelector('[data-mulai-edit]').addEventListener('click', () => {
            kunci(false);
            hitungUbah();
            isian[0]?.focus();
        });
        wadah.querySelector('[data-batal-edit]').addEventListener('click', async () => {
            if (hitungUbah()) {
                const jawab = await Swal.fire({
                    icon: 'warning', title: 'Buang perubahan?', text: 'Perubahan yang belum disimpan akan dikembalikan ke data semula.',
                    showCancelButton: true, confirmButtonText: 'Ya, buang', cancelButtonText: 'Lanjut edit',
                    confirmButtonColor: '#dc2626', focusCancel: true, reverseButtons: true,
                });
                if (!jawab.isConfirmed) return;
                form.reset();
                isian.forEach((el) => el.dispatchEvent(new Event('input'))); // label, bobot, dan tanda ikut kembali
            }
            kunci(true);
        });
        // Pada mode lihat formulir tidak boleh terkirim (misalnya karena tombol Enter)
        form.addEventListener('submit', (ev) => {
            if (!sedangEdit()) { ev.preventDefault(); ev.stopImmediatePropagation(); }
        });
        const sebelumnya = adaPerubahan;
        adaPerubahan = () => sebelumnya() || (sedangEdit() && hitungUbah() > 0);
    });
    // Peringatan browser bila pindah halaman sementara masih ada perubahan yang belum disimpan
    window.addEventListener('beforeunload', (ev) => {
        if (!sedangKirim && adaPerubahan()) ev.preventDefault();
    });

    // Konfirmasi sebelum menyimpan; setelah "Ya, simpan" formulir dikirim ulang lewat requestSubmit
    // agar validasi isian dan tanda "Memproses..." di bawah tetap berjalan
    document.querySelectorAll('form[data-simpan]').forEach((form) => {
        form.addEventListener('submit', async (ev) => {
            if (form.dataset.yakin) { delete form.dataset.yakin; return; }
            ev.preventDefault();

            // Peringatan tambahan bila data di halaman belum lengkap
            const catatan = [];
            if (form.querySelector('#indikator-bobot.text-bg-danger')) {
                const selisih = document.getElementById('keterangan-bobot').textContent.trim();
                catatan.push('Perhatian: total bobot ' + selisih.charAt(0).toLowerCase() + selisih.slice(1));
            }
            const kosong = form.querySelectorAll('.isian-nilai.kosong').length;
            if (kosong) catatan.push('Perhatian: ' + kosong + ' nilai belum diisi dan akan disimpan sebagai 0.');

            const jawab = await Swal.fire({
                icon: catatan.length ? 'warning' : 'question',
                title: form.dataset.simpan,
                text: [form.dataset.simpanTeks, ...catatan].filter(Boolean).join(' '),
                showCancelButton: true, confirmButtonText: 'Ya, simpan', cancelButtonText: 'Batal',
                confirmButtonColor: gaya('--utama'), reverseButtons: true,
                target: form.closest('.modal') || 'body', // di dalam pop-up agar tombolnya tetap bisa difokus
            });
            if (!jawab.isConfirmed) return;
            form.dataset.yakin = '1';
            form.requestSubmit();
        });
    });

    // Tombol menampilkan tanda proses dan terkunci agar data tidak terkirim dua kali
    document.querySelectorAll('form[method="post"]').forEach((form) => {
        form.addEventListener('submit', (ev) => {
            if (ev.defaultPrevented) return;
            sedangKirim = true;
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
            if (await konfirmasiHapus('Hapus data ini?', tautan.dataset.hapus)) window.location.href = tautan.href;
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
                // Pada kriteria cost, 0 adalah nilai sah (misalnya 0 kali terlambat)
                const nol = el.dataset.sifat === 'cost' ? el.value.trim() === '' : !(parseFloat(el.value) > 0);
                el.classList.toggle('kosong', nol);
                if (nol) kosong++;
            });
            info.hidden = kosong === 0;
            info.querySelector('span').textContent = kosong + ' nilai belum diisi. Lengkapi dahulu karena angka 0 ikut dihitung.';
        };
        // Label kategori (Sangat Baik ... Sangat Kurang Baik) ikut berubah saat angka diketik
        const skala = JSON.parse(document.querySelector('[data-skala]').dataset.skala);
        isianNilai.forEach((el) => el.addEventListener('input', () => {
            const label = el.nextElementSibling;
            const nilai = parseFloat(el.value);
            if (Number.isNaN(nilai)) { label.hidden = true; return; }
            const cost = el.dataset.sifat === 'cost';
            const [, tingkat, kategori] = skala[cost ? 'cost' : 'benefit'].find(([batas]) => (cost ? nilai <= batas : nilai > batas));
            label.hidden = false;
            label.className = 'kat k' + tingkat;
            label.textContent = kategori;
        }));
        isianNilai.forEach((el) => el.addEventListener('input', periksa));
        periksa();
    }

    // Kelola Admin: isi pop-up sesuai akun yang dipilih
    document.querySelectorAll('#modal-ubah, #modal-password').forEach((modal) => {
        modal.addEventListener('show.bs.modal', (ev) => {
            const data = ev.relatedTarget.dataset;
            const form = modal.querySelector('form');
            form.reset();
            form.elements.id.value = data.id;
            if (form.elements.nama) form.elements.nama.value = data.nama;
            if (form.elements.username) form.elements.username.value = data.username;
            if (form.elements.role) {
                form.elements.role.value = data.role;
                modal.querySelector('[data-pilih-role]').hidden = 'sendiri' in data; // role sendiri tidak dapat diubah
            }
            const nama = modal.querySelector('[data-isi-nama]');
            if (nama) nama.textContent = data.nama + ' (' + data.username + ')';
            form.querySelectorAll('[data-tampil-password]').forEach((kotak) => kotak.dispatchEvent(new Event('change')));
        });
    });
    document.querySelectorAll('[data-tampil-password]').forEach((kotak) => {
        const { password, ulangi } = kotak.form.elements;
        kotak.addEventListener('change', () => {
            password.type = ulangi.type = kotak.checked ? 'text' : 'password';
        });
        const cocokkan = () => ulangi.setCustomValidity(password.value === ulangi.value ? '' : 'Password tidak sama.');
        [password, ulangi].forEach((el) => el.addEventListener('input', cocokkan));
    });
    const modalGagal = document.querySelector('.modal[data-buka]');
    if (modalGagal) new bootstrap.Modal(modalGagal).show();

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
        // Skala tampilan (--skala) membuat Chart.js salah membaca posisi kursor, jadi dihitung ulang
        // dari perbandingan letak kursor terhadap ukuran kanvas yang terlihat di layar
        const posisiKursor = {
            id: 'posisiKursor',
            beforeEvent(chart, args) {
                const asli = args.event.native;
                const titik = asli?.touches?.[0] ?? asli;
                if (titik?.clientX === undefined) return;
                const kotak = chart.canvas.getBoundingClientRect();
                args.event.x = (titik.clientX - kotak.left) / kotak.width * chart.width;
                args.event.y = (titik.clientY - kotak.top) / kotak.height * chart.height;
                args.inChartArea = chart.isPointInArea(args.event);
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
                    tooltip: { displayColors: false, caretPadding: 58, callbacks: {
                        label: (c) => 'Nilai utilitas: ' + format(data[c.dataIndex].total, 4),
                        afterLabel: (c) => 'Peringkat: ' + data[c.dataIndex].peringkat,
                    } },
                },
            },
            plugins: [posisiKursor, labelNilai],
        });
        // Batang memanjang dari nol sampai nilai sebenarnya
        animasikan(1000, (p) => {
            grafik.data.datasets[0].data = data.map((d) => d.total * p);
            grafik.update('none');
        });
    }
})();
