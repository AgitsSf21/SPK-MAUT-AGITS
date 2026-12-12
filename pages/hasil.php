<?php
/** Halaman Hasil dan Peringkat akhir (Tabel 4 pada jurnal). */
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../lib/maut.php';
wajib_login();

$kriteria   = $koneksi->query('SELECT * FROM kriteria ORDER BY kode')->fetch_all(MYSQLI_ASSOC);
$alternatif = $koneksi->query('SELECT * FROM alternatif ORDER BY id')->fetch_all(MYSQLI_ASSOC);

$penilaian = [];
$baris = $koneksi->query('SELECT alternatif_id, kriteria_id, nilai FROM penilaian');
while ($r = $baris->fetch_assoc()) {
    $penilaian[(int) $r['alternatif_id']][(int) $r['kriteria_id']] = (float) $r['nilai'];
}

$siap  = $kriteria && $alternatif;
$hasil = $siap ? maut_hitung($kriteria, $alternatif, $penilaian) : [];

$totalBobot  = maut_total_bobot($kriteria);
$pakaiGrafik = $siap;
$dataGrafik  = array_map(static fn(array $h): array => [
    'kode' => $h['kode'], 'nama' => $h['nama'], 'total' => $h['total'], 'peringkat' => $h['peringkat'],
], $hasil);

$judul   = 'Hasil dan Peringkat';
$halaman = 'hasil';
require __DIR__ . '/../templates/header.php';
?>

<?php if (!$siap): ?>
    <div class="alert alert-warning">Data belum lengkap, perhitungan belum dapat ditampilkan.</div>
<?php else: ?>

<?php if (abs($totalBobot - 1.0) > 0.0001): ?>
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle me-2"></i>Total bobot kriteria saat ini <strong><?= fmt($totalBobot, 4) ?></strong>, seharusnya 1,00.
        Perbaiki terlebih dahulu di <a href="kriteria.php" class="alert-link">Data Kriteria</a>.
    </div>
<?php endif; ?>

<div class="row g-4 mb-4 no-cetak">
    <div class="col-xl-5">
        <div class="kartu h-100 mb-0 d-flex flex-column">
            <h2>Tiga Karyawan Teratas</h2>
            <div class="podium mt-auto">
                <?php foreach (array_slice($hasil, 0, 3) as $i => $h): ?>
                    <div class="tempat posisi-<?= $i + 1 ?>">
                        <?php if ($i === 0): ?><div class="piala"><i class="bi bi-trophy-fill"></i></div><?php endif; ?>
                        <div class="nama"><?= e($h['nama']) ?></div>
                        <div class="skor"><?= fmt($h['total'], 4) ?></div>
                        <div class="balok"><?= $h['peringkat'] ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="col-xl-7">
        <div class="kartu h-100 mb-0">
            <h2>Nilai Utilitas per Karyawan</h2>
    <div class="grafik">
        <canvas id="grafik-peringkat" role="img" aria-label="Grafik batang nilai utilitas setiap karyawan"
                data-hasil="<?= e(json_encode($dataGrafik)) ?>"></canvas>
    </div>
        </div>
    </div>
</div>

<div class="kartu">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <h2>Hasil Akhir Perhitungan dan Peringkat MAUT</h2>
            <p class="keterangan">
                Karyawan terbaik yang direkomendasikan sistem adalah
                <strong><?= e($hasil[0]['nama']) ?> (<?= e($hasil[0]['kode']) ?>)</strong>
                dengan nilai utilitas total U = <strong><?= fmt($hasil[0]['total'], 4) ?></strong>.
            </p>
        </div>
        <div class="d-flex gap-2 mb-3 no-cetak">
            <a href="proses.php" class="btn btn-outline-primary"><i class="bi bi-calculator me-1"></i>Lihat Tahapan</a>
            <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak Hasil</button>
        </div>
    </div>
    <div class="table-responsive">
    <table class="table table-hover tabel-hasil">
        <thead>
            <tr>
                <th style="width:100px" class="text-center">Peringkat</th><th style="width:90px">Kode</th>
                <th>Nama Karyawan</th><th style="width:180px" class="text-center">Nilai Utilitas (U)</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($hasil as $i => $h): ?>
            <tr <?= $h['peringkat'] === 1 ? 'class="juara"' : '' ?> style="--urut:<?= min($i, 12) ?>">
                <td class="angka"><?= $h['peringkat'] ?></td>
                <td><span class="kode"><?= e($h['kode']) ?></span></td>
                <td>
                    <?= e($h['nama']) ?>
                    <?php if ($h['peringkat'] === 1): ?><span class="badge text-bg-success ms-2">Karyawan Terbaik</span><?php endif; ?>
                </td>
                <td class="angka"><?= fmt($h['total'], 4) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<div class="kartu">
    <h2>Ringkasan Parameter Penilaian</h2>
    <p class="keterangan">
        Perhitungan di atas menggunakan <?= count($kriteria) ?> kriteria dengan total bobot
        <?= fmt($totalBobot, 2) ?> terhadap <?= count($alternatif) ?> orang karyawan.
    </p>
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
