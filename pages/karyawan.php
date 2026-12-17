<?php
/** Halaman Data Karyawan (alternatif A1..An). */
require_once __DIR__ . '/../config/koneksi.php';
wajib_login();

$pesan = '';
$jenis = 'ok';

if (($_POST['aksi'] ?? '') === 'tambah') {
    $kode = strtoupper(trim($_POST['kode'] ?? ''));
    $nama = trim($_POST['nama'] ?? '');

    if ($kode === '' || $nama === '') {
        $pesan = 'Kode dan nama karyawan wajib diisi.';
        $jenis = 'salah';
    } else {
        try {
            $stmt = $koneksi->prepare('INSERT INTO alternatif (kode, nama) VALUES (?, ?)');
            $stmt->bind_param('ss', $kode, $nama);
            $stmt->execute();
            $idBaru = $koneksi->insert_id;
            $stmt->close();

            // Siapkan baris penilaian kosong untuk seluruh kriteria
            $kriteria = $koneksi->query('SELECT id FROM kriteria')->fetch_all(MYSQLI_ASSOC);
            $isi = $koneksi->prepare('INSERT INTO penilaian (alternatif_id, kriteria_id, nilai) VALUES (?, ?, 0)');
            foreach ($kriteria as $k) {
                $idK = (int) $k['id'];
                $isi->bind_param('ii', $idBaru, $idK);
                $isi->execute();
            }
            $isi->close();

            $pesan = 'Karyawan ' . $kode . ' berhasil ditambahkan. Silakan isi nilainya pada menu Input Penilaian.';
        } catch (mysqli_sql_exception $e) {
            $pesan = 'Gagal menambah karyawan. Kode mungkin sudah digunakan.';
            $jenis = 'salah';
        }
    }
}

if (($_POST['aksi'] ?? '') === 'simpan') {
    $stmt = $koneksi->prepare('UPDATE alternatif SET nama = ? WHERE id = ?');
    foreach (($_POST['nama'] ?? []) as $id => $nama) {
        $id   = (int) $id;
        $nama = trim($nama);
        $stmt->bind_param('si', $nama, $id);
        $stmt->execute();
    }
    $stmt->close();
    $pesan = 'Data karyawan berhasil diperbarui.';
}

if (isset($_GET['hapus'])) {
    $id   = (int) $_GET['hapus'];
    $stmt = $koneksi->prepare('DELETE FROM alternatif WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    $pesan = 'Data karyawan berhasil dihapus.';
}

$alternatif = $koneksi->query('SELECT * FROM alternatif ORDER BY id')->fetch_all(MYSQLI_ASSOC);

$judul   = 'Data Karyawan';
$halaman = 'karyawan';
require __DIR__ . '/../templates/header.php';
?>

<div class="kartu" data-edit>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h2>Data Karyawan (Alternatif)</h2>
            <div class="redup">Jumlah karyawan yang dinilai saat ini: <strong><?= count($alternatif) ?> orang</strong>.</div>
        </div>
        <div class="alat d-flex flex-wrap gap-2 no-cetak">
            <input type="search" id="cari-karyawan" class="form-control" style="width:220px"
                   placeholder="Cari kode atau nama" aria-label="Cari karyawan">
            <button type="button" class="btn btn-outline-primary" data-mulai-edit data-saat="baca"><i class="bi bi-pencil-square me-1"></i>Edit</button>
            <span class="tanda-edit" data-saat="edit"><i class="bi bi-pencil-fill"></i>Mode edit</span>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-tambah" data-saat="baca">
                <i class="bi bi-person-plus me-1"></i>Tambah Karyawan
            </button>
        </div>
    </div>

    <form method="post" action="karyawan.php" class="mode-baca" data-simpan="Simpan perubahan data karyawan?" data-simpan-teks="Nama karyawan yang diubah akan diperbarui.">
        <input type="hidden" name="aksi" value="simpan">
        <div class="table-responsive">
        <table class="table tabel-karyawan">
            <thead>
                <tr>
                    <th style="width:60px" class="text-center">No</th>
                    <th style="width:90px">Kode</th>
                    <th>Nama Karyawan</th>
                    <th style="width:80px" class="no-cetak text-center" data-saat="baca">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($alternatif as $i => $a): ?>
                <tr data-baris-karyawan data-kode="<?= e($a['kode']) ?>">
                    <td class="angka"><?= $i + 1 ?></td>
                    <td><span class="kode"><?= e($a['kode']) ?></span></td>
                    <td><input type="text" class="form-control" name="nama[<?= $a['id'] ?>]" value="<?= e($a['nama']) ?>" readonly required maxlength="100"
                               aria-label="Nama karyawan <?= e($a['kode']) ?>"></td>
                    <td class="text-center no-cetak" data-saat="baca">
                        <a href="karyawan.php?hapus=<?= $a['id'] ?>" class="btn btn-sm btn-outline-danger"
                           data-hapus="<?= e($a['nama']) ?> (<?= e($a['kode']) ?>) beserta seluruh nilainya akan dihapus."
                           aria-label="Hapus karyawan <?= e($a['kode']) ?>"><i class="bi bi-trash"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
                <tr id="cari-kosong" hidden><td colspan="4" class="text-center redup py-4">Karyawan tidak ditemukan.</td></tr>
            </tbody>
        </table>
        </div>
        <?php $teksSimpan = 'Simpan Perubahan'; require __DIR__ . '/../templates/bar-simpan.php'; ?>
    </form>
</div>

<div class="modal fade" id="modal-tambah" tabindex="-1" aria-labelledby="judul-tambah" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="karyawan.php" class="modal-content" data-simpan="Tambah karyawan ini?" data-simpan-teks="Karyawan baru akan ditambahkan. Jangan lupa isi nilainya di Input Penilaian.">
            <input type="hidden" name="aksi" value="tambah">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="judul-tambah">Tambah Karyawan</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-4">
                    <label class="form-label" for="kode">Kode</label>
                    <input type="text" class="form-control" id="kode" name="kode" maxlength="5" placeholder="A11" required>
                </div>
                <div class="col-8">
                    <label class="form-label" for="nama">Nama Karyawan</label>
                    <input type="text" class="form-control" id="nama" name="nama" maxlength="100" placeholder="Nama lengkap" required>
                </div>
                <div class="col-12 redup small">Nilai awal karyawan baru adalah 0. Segera lengkapi di Input Penilaian.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Tambah</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>
