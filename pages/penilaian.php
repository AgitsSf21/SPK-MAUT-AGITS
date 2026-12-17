<?php
/** Halaman Input Penilaian: matriks keputusan (Tabel 2 pada jurnal). */
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../lib/skala.php';
wajib_login();

$pesan = '';

if (($_POST['aksi'] ?? '') === 'simpan') {
    $stmt = $koneksi->prepare(
        'INSERT INTO penilaian (alternatif_id, kriteria_id, nilai) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)'
    );

    foreach (($_POST['nilai'] ?? []) as $idA => $kolom) {
        foreach ($kolom as $idK => $nilai) {
            $idA   = (int) $idA;
            $idK   = (int) $idK;
            $nilai = (float) str_replace(',', '.', $nilai);
            $stmt->bind_param('iid', $idA, $idK, $nilai);
            $stmt->execute();
        }
    }
    $stmt->close();
    $pesan = 'Nilai penilaian berhasil disimpan. Silakan buka menu Proses MAUT untuk melihat perhitungannya.';
}

$kriteria   = $koneksi->query('SELECT * FROM kriteria ORDER BY kode')->fetch_all(MYSQLI_ASSOC);
$alternatif = $koneksi->query('SELECT * FROM alternatif ORDER BY id')->fetch_all(MYSQLI_ASSOC);

$penilaian = [];
$baris = $koneksi->query('SELECT alternatif_id, kriteria_id, nilai FROM penilaian');
while ($r = $baris->fetch_assoc()) {
    $penilaian[(int) $r['alternatif_id']][(int) $r['kriteria_id']] = (float) $r['nilai'];
}

$judul   = 'Input Penilaian';
$halaman = 'penilaian';
require __DIR__ . '/../templates/header.php';
?>

<?php if (!$kriteria || !$alternatif): ?>
    <div class="alert alert-warning">Data kriteria atau data karyawan masih kosong.</div>
<?php else: ?>
<div class="kartu" data-edit>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <h2>Matriks Keputusan (Data Penilaian Alternatif)</h2>
            <p class="keterangan">Kriteria benefit diisi nilai 1&ndash;100, kriteria cost diisi jumlah kejadian (boleh 0). Kolom berwarna kuning berarti nilai benefit masih 0.
                Kategori di bawah setiap nilai muncul otomatis sebagai panduan dan tidak mengubah perhitungan MAUT.</p>
        </div>
        <div class="alat d-flex flex-wrap gap-2 mb-3 no-cetak">
            <button type="button" class="btn btn-outline-primary" data-mulai-edit data-saat="baca"><i class="bi bi-pencil-square me-1"></i>Edit</button>
            <span class="tanda-edit" data-saat="edit"><i class="bi bi-pencil-fill"></i>Mode edit</span>
        </div>
    </div>

    <details class="lipat-skala no-cetak">
        <summary>
            <i class="bi bi-info-circle"></i>Lihat keterangan skala penilaian
            <span class="contoh-kat" aria-hidden="true"><?php foreach (SKALA_NILAI['benefit'] as [, $tingkat]): ?><span class="kat k<?= $tingkat ?>"></span><?php endforeach; ?></span>
        </summary>
        <div class="isi-lipat">
            <?php require __DIR__ . '/../templates/skala.php'; ?>
            <p class="redup small mb-0 mt-2">Penjelasan lengkap ada di menu <a href="kriteria.php">Data Kriteria</a>.</p>
        </div>
    </details>

    <div id="info-kosong" class="alert alert-warning py-2" hidden>
        <i class="bi bi-exclamation-circle me-2"></i><span></span>
    </div>

    <form method="post" action="penilaian.php" class="mode-baca" data-simpan="Simpan penilaian?" data-simpan-teks="Seluruh nilai pada tabel akan disimpan dan hasil perhitungan MAUT ikut berubah.">
        <input type="hidden" name="aksi" value="simpan">
        <div class="table-responsive">
        <table class="table tabel-nilai kartu-hp" data-skala="<?= e(json_encode(SKALA_NILAI)) ?>">
            <thead>
                <tr>
                    <th style="width:80px">Kode</th>
                    <th>Nama Karyawan</th>
                    <?php foreach ($kriteria as $k): ?>
                        <th class="text-center" title="<?= e($k['nama']) ?>"><?= e($k['kode']) ?><span class="satuan"><?= $k['sifat'] === 'cost' ? 'jumlah kali' : '1–100' ?></span></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($alternatif as $a): ?>
                <tr>
                    <td class="sel-kode"><span class="kode"><?= e($a['kode']) ?></span></td>
                    <td class="sel-nama text-nowrap"><?= e($a['nama']) ?></td>
                    <?php foreach ($kriteria as $k): $nilai = (float) ($penilaian[$a['id']][$k['id']] ?? 0); [$tingkat, $kategori] = skala_kategori($nilai, $k['sifat']); ?>
                        <td data-label="<?= e($k['kode'] . ' ' . $k['nama']) ?>">
                            <input type="number" class="form-control isian-nilai" step="1" min="0" required readonly data-sifat="<?= e($k['sifat']) ?>"
                                   name="nilai[<?= $a['id'] ?>][<?= $k['id'] ?>]"
                                   aria-label="Nilai <?= e($k['nama']) ?> untuk <?= e($a['nama']) ?>"
                                   value="<?= rtrim(rtrim(number_format($nilai, 2, '.', ''), '0'), '.') ?>">
                            <span class="kat k<?= $tingkat ?>" aria-live="polite"><?= $kategori ?></span>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <div class="d-flex flex-wrap justify-content-end gap-2 mt-3 no-cetak" data-saat="baca">
            <a href="proses.php" class="btn btn-outline-primary"><i class="bi bi-calculator me-1"></i>Lihat Proses MAUT</a>
        </div>
        <?php $teksSimpan = 'Simpan Penilaian'; require __DIR__ . '/../templates/bar-simpan.php'; ?>
    </form>
</div>

<div class="kartu">
    <h2 class="mb-3">Keterangan Kriteria</h2>
    <div class="table-responsive">
    <table class="table">
        <thead><tr><th style="width:80px">Kode</th><th>Kriteria</th><th style="width:120px">Sifat</th><th style="width:110px" class="text-center">Bobot</th></tr></thead>
        <tbody>
        <?php foreach ($kriteria as $k): ?>
            <tr>
                <td><span class="kode"><?= e($k['kode']) ?></span></td>
                <td><?= e($k['nama']) ?></td>
                <td><span class="badge sifat-<?= e($k['sifat']) ?>"><?= ucfirst(e($k['sifat'])) ?></span></td>
                <td class="angka"><?= fmt((float) $k['bobot'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../templates/footer.php'; ?>
