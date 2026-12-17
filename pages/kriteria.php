<?php
/** Halaman Data Kriteria dan Bobot (Tabel 1 pada jurnal). */
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../lib/maut.php';
require_once __DIR__ . '/../lib/skala.php';
wajib_login();

$pesan = '';
$jenis = 'ok';

// ---------- Tambah kriteria ----------
if (($_POST['aksi'] ?? '') === 'tambah') {
    $kode  = strtoupper(trim($_POST['kode'] ?? ''));
    $nama  = trim($_POST['nama'] ?? '');
    $sifat = ($_POST['sifat'] ?? 'benefit') === 'cost' ? 'cost' : 'benefit';
    $bobot = (float) str_replace(',', '.', $_POST['bobot'] ?? '0');

    if ($kode === '' || $nama === '') {
        $pesan = 'Kode dan nama kriteria wajib diisi.';
        $jenis = 'salah';
    } else {
        try {
            $stmt = $koneksi->prepare('INSERT INTO kriteria (kode, nama, sifat, bobot) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('sssd', $kode, $nama, $sifat, $bobot);
            $stmt->execute();
            $stmt->close();
            $pesan = 'Kriteria ' . $kode . ' berhasil ditambahkan.';
        } catch (mysqli_sql_exception $e) {
            $pesan = 'Gagal menambah kriteria. Kode kriteria mungkin sudah dipakai.';
            $jenis = 'salah';
        }
    }
}

// ---------- Simpan perubahan bobot / sifat ----------
if (($_POST['aksi'] ?? '') === 'simpan') {
    $stmt = $koneksi->prepare('UPDATE kriteria SET nama = ?, sifat = ?, bobot = ? WHERE id = ?');
    foreach (($_POST['bobot'] ?? []) as $id => $nilaiBobot) {
        $id    = (int) $id;
        $nama  = trim($_POST['nama'][$id] ?? '');
        $sifat = ($_POST['sifat'][$id] ?? 'benefit') === 'cost' ? 'cost' : 'benefit';
        $bobot = (float) str_replace(',', '.', $nilaiBobot);
        $stmt->bind_param('ssdi', $nama, $sifat, $bobot, $id);
        $stmt->execute();
    }
    $stmt->close();
    $pesan = 'Perubahan kriteria berhasil disimpan.';
}

// ---------- Hapus kriteria ----------
if (isset($_GET['hapus'])) {
    $id   = (int) $_GET['hapus'];
    $stmt = $koneksi->prepare('DELETE FROM kriteria WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    $pesan = 'Kriteria berhasil dihapus beserta nilai penilaiannya.';
}

$kriteria   = $koneksi->query('SELECT * FROM kriteria ORDER BY kode')->fetch_all(MYSQLI_ASSOC);
$totalBobot = maut_total_bobot($kriteria);

$judul   = 'Data Kriteria';
$halaman = 'kriteria';
require __DIR__ . '/../templates/header.php';
?>

<div class="kartu" data-edit>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <h2>Kriteria dan Bobot Penilaian</h2>
            <p class="keterangan">
                <strong>Benefit</strong>: semakin besar nilainya semakin baik.
                <strong>Cost</strong>: semakin kecil nilainya semakin baik.<br>
                Bobot ditulis dalam bentuk desimal, misalnya 0.20 untuk bobot 20%.
            </p>
        </div>
        <div class="alat d-flex flex-wrap gap-2 mb-3 no-cetak">
            <button type="button" class="btn btn-outline-primary" data-mulai-edit data-saat="baca"><i class="bi bi-pencil-square me-1"></i>Edit</button>
            <span class="tanda-edit" data-saat="edit"><i class="bi bi-pencil-fill"></i>Mode edit</span>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-tambah" data-saat="baca">
                <i class="bi bi-plus-lg me-1"></i>Tambah Kriteria
            </button>
        </div>
    </div>

    <form method="post" action="kriteria.php" class="mode-baca" data-simpan="Simpan perubahan kriteria?" data-simpan-teks="Nama, sifat, dan bobot kriteria akan diperbarui dan hasil perhitungan MAUT ikut berubah.">
        <input type="hidden" name="aksi" value="simpan">
        <div class="table-responsive">
        <table class="table tabel-kriteria kartu-hp">
            <thead>
                <tr>
                    <th style="width:80px">Kode</th>
                    <th>Kriteria</th>
                    <th style="width:150px">Sifat</th>
                    <th style="width:140px">Bobot (w)</th>
                    <th style="width:80px" class="no-cetak text-center" data-saat="baca">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($kriteria as $k): ?>
                <tr>
                    <td class="sel-kode"><span class="kode"><?= e($k['kode']) ?></span></td>
                    <td class="sel-penuh" data-label="Nama kriteria"><input type="text" class="form-control" name="nama[<?= $k['id'] ?>]" value="<?= e($k['nama']) ?>" readonly required maxlength="100"
                               aria-label="Nama kriteria <?= e($k['kode']) ?>"></td>
                    <td data-label="Sifat">
                        <select class="form-select" name="sifat[<?= $k['id'] ?>]" disabled aria-label="Sifat kriteria <?= e($k['kode']) ?>">
                            <option value="benefit" <?= $k['sifat'] === 'benefit' ? 'selected' : '' ?>>Benefit</option>
                            <option value="cost"    <?= $k['sifat'] === 'cost'    ? 'selected' : '' ?>>Cost</option>
                        </select>
                    </td>
                    <td data-label="Bobot (w)"><input type="number" class="form-control isian-bobot" step="0.01" min="0" max="1" required readonly
                               name="bobot[<?= $k['id'] ?>]" aria-label="Bobot kriteria <?= e($k['kode']) ?>"
                               value="<?= rtrim(rtrim(number_format((float)$k['bobot'], 4, '.', ''), '0'), '.') ?>"></td>
                    <td class="sel-aksi text-center no-cetak" data-saat="baca">
                        <a href="kriteria.php?hapus=<?= $k['id'] ?>" class="btn btn-sm btn-outline-danger"
                           data-hapus="Kriteria <?= e($k['kode']) ?> (<?= e($k['nama']) ?>) beserta seluruh nilainya akan dihapus."
                           aria-label="Hapus kriteria <?= e($k['kode']) ?>"><i class="bi bi-trash"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3">
            <div aria-live="polite">
                Total bobot:
                <span id="indikator-bobot" class="badge fs-6 <?= abs($totalBobot - 1.0) > 0.0001 ? 'text-bg-danger' : 'text-bg-success' ?>"><?= fmt($totalBobot, 2) ?></span>
                <span id="keterangan-bobot" class="redup ms-1"></span>
            </div>
        </div>
        <?php $teksSimpan = 'Simpan Perubahan'; require __DIR__ . '/../templates/bar-simpan.php'; ?>
    </form>
</div>

<div class="kartu">
    <h2><i class="bi bi-info-circle me-1"></i>Skala Penilaian</h2>
    <p class="keterangan">Nilai karyawan tetap diisi dalam bentuk angka di menu Input Penilaian. Skala ini hanya menjadi panduan membaca nilai dan tidak mengubah perhitungan MAUT.
        Skalanya tetap dari sistem dan berlaku untuk semua kriteria sesuai sifatnya: jika sifat sebuah kriteria diubah, skala yang dipakai ikut berubah.</p>
    <?php $semuaSifat = true; require __DIR__ . '/../templates/skala.php'; ?>
</div>

<div class="modal fade" id="modal-tambah" tabindex="-1" aria-labelledby="judul-tambah" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="kriteria.php" class="modal-content" data-simpan="Tambah kriteria ini?" data-simpan-teks="Kriteria baru akan ditambahkan. Jangan lupa sesuaikan bobot dan isi nilainya.">
            <input type="hidden" name="aksi" value="tambah">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="judul-tambah">Tambah Kriteria</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-4">
                    <label class="form-label" for="kode">Kode</label>
                    <input type="text" class="form-control" id="kode" name="kode" maxlength="5" placeholder="C6" required>
                </div>
                <div class="col-8">
                    <label class="form-label" for="nama">Nama Kriteria</label>
                    <input type="text" class="form-control" id="nama" name="nama" maxlength="100" placeholder="Inisiatif Kerja" required>
                </div>
                <div class="col-6">
                    <label class="form-label" for="sifat">Sifat</label>
                    <select class="form-select" id="sifat" name="sifat">
                        <option value="benefit">Benefit</option>
                        <option value="cost">Cost</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label" for="bobot">Bobot</label>
                    <input type="number" class="form-control" id="bobot" step="0.01" min="0" max="1" name="bobot" placeholder="0.10" required>
                </div>
                <div class="col-12 redup small">
                    Setelah menambah kriteria, sesuaikan bobot lain agar totalnya tetap 1,00, lalu isi nilainya di Input Penilaian.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Tambah</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>
