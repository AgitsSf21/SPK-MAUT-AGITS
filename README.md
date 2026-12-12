# Sistem Pendukung Keputusan Pemilihan Karyawan Terbaik
### Metode Multi-Attribute Utility Theory (MAUT) — Studi Kasus: PT Sinergi Mitra Produksi

Program pendamping tugas besar mata kuliah Sistem Pendukung Keputusan.
Dibangun dengan PHP native dan MySQL. Tampilan memakai Bootstrap 5.3, Bootstrap Icons,
Chart.js, dan SweetAlert2 yang tersimpan di `assets/vendor`, sehingga tetap berjalan tanpa internet.

---

## A. Cara Menjalankan di Laragon

**1. Salin folder proyek**

Ekstrak folder `spk-maut` ke dalam direktori `www` milik Laragon:

```
C:\laragon\www\spk-maut
```

Pastikan `index.php` berada tepat di `C:\laragon\www\spk-maut\index.php`
(bukan di dalam folder bertingkat seperti `spk-maut\spk-maut`).

**2. Jalankan Laragon**

Buka Laragon, lalu klik tombol **Start All** sampai Apache dan MySQL menyala.

**3. Import database**

- Klik tombol **Database** pada Laragon (atau buka `http://localhost/phpmyadmin`)
- Pilih menu **Import**
- Pilih berkas `database/spk_maut.sql`
- Klik **Go / Kirim**

Berkas SQL tersebut sudah otomatis membuat database `spk_maut` beserta seluruh
tabel dan data awal, jadi tidak perlu membuat database secara manual.

**4. Buka aplikasi**

```
http://localhost/spk-maut
```

Jika Laragon mengaktifkan *pretty URL*, alamatnya bisa juga berupa
`http://spk-maut.test`.

**5. Login**

| Username | Password |
|----------|----------|
| admin    | admin123 |

Akun ini adalah **Super Admin**. Akun lain ditambah lewat menu **Kelola Admin**, yang hanya
terlihat oleh Super Admin. Role **Admin** dapat membuka semua menu selain itu.

---

## B. Catatan Konfigurasi

Pengaturan bawaan Laragon adalah user `root` dengan password kosong, dan ini sudah
sesuai dengan isi berkas `config/koneksi.php`. Apabila password MySQL di komputer
Anda tidak kosong, ubah baris berikut:

```php
define('DB_USER', 'root');
define('DB_PASS', '');     // isi password MySQL Anda di sini
```

---

## C. Struktur Berkas

```
spk-maut/
├── index.php                 Pintu masuk, mengarahkan ke login atau halaman utama
├── config/
│   └── koneksi.php           Koneksi database dan fungsi bantu
├── auth/
│   ├── login.php             Halaman login HRD
│   └── logout.php
├── lib/
│   ├── maut.php              INTI PERHITUNGAN MAUT (normalisasi + agregasi)
│   └── akses.php             Role pengguna (Super Admin dan Admin)
├── pages/
│   ├── dashboard.php         Ringkasan data dan grafik peringkat
│   ├── kriteria.php          Kelola kriteria dan bobot          (Tabel 1)
│   ├── karyawan.php          Kelola data karyawan / alternatif
│   ├── penilaian.php         Input matriks keputusan            (Tabel 2)
│   ├── proses.php            Tahapan perhitungan MAUT           (Tabel 3)
│   ├── hasil.php             Hasil akhir dan peringkat          (Tabel 4)
│   └── admin.php             Kelola akun (khusus Super Admin)
├── panduan/
│   └── panduan-matriks-utilitas.pdf   Panduan rumus beserta contoh hitungan
├── templates/
│   ├── header.php            Kepala halaman dan menu
│   └── footer.php
├── assets/
│   ├── style.css             Gaya tampilan (warna utama diatur di :root)
│   ├── app.js                Interaksi tampilan dan grafik
│   └── vendor/               Bootstrap, Bootstrap Icons, Chart.js, SweetAlert2
└── database/
    └── spk_maut.sql          Struktur tabel + data awal
```

Seluruh rumus MAUT berada pada satu berkas `lib/maut.php` dan terpisah dari
tampilan, sehingga mudah ditunjukkan apabila ditanya saat presentasi.

---

## D. Alur Penggunaan

1. **Data Kriteria** — menentukan kriteria, sifat (benefit/cost), dan bobot.
   Total bobot wajib bernilai 1,00; sistem menampilkan peringatan bila tidak sesuai.
2. **Data Karyawan** — menambah atau mengubah alternatif yang dinilai.
3. **Input Penilaian** — mengisi nilai setiap karyawan pada tiap kriteria (skala 1–100).
4. **Proses MAUT** — menampilkan tiga tahapan perhitungan secara berurutan:
   nilai maks/min, matriks utilitas, dan perkalian bobot dengan nilai utilitas.
5. **Hasil & Peringkat** — menampilkan peringkat akhir beserta rekomendasi karyawan terbaik.

---

## E. Rumus yang Digunakan

**Langkah 1 — Normalisasi (nilai utilitas)**

Kriteria benefit (semakin besar semakin baik):

```
u_i(x) = ( x_ij − Min(x_i) ) / ( Maks(x_i) − Min(x_i) )
```

Kriteria cost (semakin kecil semakin baik):

```
u_i(x) = ( Maks(x_i) − x_ij ) / ( Maks(x_i) − Min(x_i) )
```

**Langkah 2 — Nilai utilitas total**

```
U(x) = Σ ( w_j × u_i(x) )
```

Karena total bobot bernilai 1 dan setiap nilai utilitas berada pada rentang 0–1,
maka nilai U(x) juga selalu berada pada rentang 0 sampai 1.

---

## F. Hasil yang Diharapkan

Setelah database di-import, halaman **Hasil & Peringkat** akan menampilkan nilai
yang sama persis dengan perhitungan manual pada jurnal:

| Peringkat | Kode | Nama Karyawan | Nilai Utilitas (U) |
|-----------|------|---------------|--------------------|
| 1 | A6  | Maya Lestari  | 0,9792 |
| 2 | A3  | Andi Wijaya   | 0,8513 |
| 3 | A10 | Wulan Sari    | 0,8458 |
| 4 | A5  | Dedi Prasetyo | 0,6517 |
| 5 | A1  | Budi Santoso  | 0,6174 |
| 6 | A2  | Siti Aminah   | 0,5400 |
| 7 | A8  | Indah Permatasari | 0,4466 |
| 8 | A9  | Rizal Hidayat | 0,2383 |
| 9 | A4  | Rina Kurniawati | 0,2033 |
| 10 | A7 | Fajar Nugroho | 0,0000 |

Perhitungan bersifat dinamis, bukan nilai tetap yang ditulis langsung pada kode.
Apabila nilai, bobot, kriteria, atau jumlah karyawan diubah, seluruh hasil ikut
dihitung ulang secara otomatis.

---

## G. Pengambilan Screenshot untuk Jurnal

Gunakan **Snipping Tool** (tombol `Windows + Shift + S`) pada halaman berikut:

- **Gambar 1** — halaman *Data Kriteria* atau *Input Penilaian*
- **Gambar 2** — halaman *Hasil & Peringkat*

Sertakan bagian address bar yang memperlihatkan `localhost/spk-maut` agar terlihat
bahwa sistem benar-benar dijalankan.
