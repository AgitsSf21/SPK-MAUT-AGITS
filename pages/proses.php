<?php
/**
 * Halaman Proses MAUT.
 * Menampilkan tahapan perhitungan secara berurutan agar mudah ditelusuri:
 *   Tahap 1 : nilai minimum dan maksimum setiap kriteria
 *   Tahap 2 : matriks nilai utilitas hasil normalisasi (Tabel 3)
 *   Tahap 3 : perkalian bobot dengan nilai utilitas dan penjumlahannya (Tabel 4)
 */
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

$totalBobot = maut_total_bobot($kriteria);
$siap       = $kriteria && $alternatif;

if ($siap) {
    $batas    = maut_batas_nilai($kriteria, $penilaian);
    $utilitas = maut_matriks_utilitas($kriteria, $alternatif, $penilaian);
    $hasil    = maut_hitung($kriteria, $alternatif, $penilaian);
}

$judul   = 'Proses MAUT';
$halaman = 'proses';
require __DIR__ . '/../templates/header.php';
?>

<?php if (!$siap): ?>
    <div class="alert alert-warning">Data kriteria atau data karyawan masih kosong, perhitungan belum dapat dijalankan.</div>
<?php else: ?>

<?php if (abs($totalBobot - 1.0) > 0.0001): ?>
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle me-2"></i>Total bobot kriteria saat ini <strong><?= fmt($totalBobot, 4) ?></strong>, seharusnya 1,00.
        Perbaiki terlebih dahulu di <a href="kriteria.php" class="alert-link">Data Kriteria</a>.
    </div>
<?php endif; ?>

<ul class="nav tahapan no-cetak" role="tablist">
    <?php foreach (['Nilai Maks & Min', 'Matriks Utilitas', 'Nilai Total U(x)'] as $i => $label): ?>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $i === 0 ? 'active' : '' ?>" id="tab-<?= $i + 1 ?>" data-bs-toggle="tab"
                    data-bs-target="#tahap-<?= $i + 1 ?>" type="button" role="tab" aria-controls="tahap-<?= $i + 1 ?>"
                    aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><strong><?= $i + 1 ?>.</strong> <?= e($label) ?></button>
        </li>
    <?php endforeach; ?>
</ul>

<div class="tab-content">

<!-- ============ TAHAP 1 ============ -->
<div class="tab-pane fade show active" id="tahap-1" role="tabpanel" aria-labelledby="tab-1" tabindex="0">
<div class="kartu">
    <h2>Tahap 1. Nilai Maksimum dan Minimum Setiap Kriteria</h2>
    <p class="keterangan">
        Normalisasi pada metode MAUT membutuhkan nilai tertinggi dan terendah dari seluruh
        alternatif pada masing-masing kriteria.
    </p>
    <div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th style="width:80px">Kode</th><th>Kriteria</th><th>Sifat</th>
                <th class="text-center">Bobot (w)</th><th class="text-center">Maks</th><th class="text-center">Min</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($kriteria as $k): ?>
            <tr>
                <td><span class="kode"><?= e($k['kode']) ?></span></td>
                <td><?= e($k['nama']) ?></td>
                <td><span class="badge sifat-<?= e($k['sifat']) ?>"><?= ucfirst(e($k['sifat'])) ?></span></td>
                <td class="angka"><?= fmt((float) $k['bobot'], 2) ?></td>
                <td class="angka"><?= fmt($batas[$k['id']]['max'], 0) ?></td>
                <td class="angka"><?= fmt($batas[$k['id']]['min'], 0) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><td colspan="3" class="text-end">Total Bobot</td><td class="angka"><?= fmt($totalBobot, 2) ?></td><td colspan="2"></td></tr>
        </tfoot>
    </table>
    </div>
</div>
</div>

<!-- ============ TAHAP 2 ============ -->
<div class="tab-pane fade" id="tahap-2" role="tabpanel" aria-labelledby="tab-2" tabindex="0">
<div class="kartu">
    <h2>Tahap 2. Matriks Nilai Utilitas (Normalisasi Linear)</h2>
    <div class="rumus">
        <div>Benefit:&nbsp; u<sub>i</sub>(x) = ( x<sub>ij</sub> &minus; Min(x<sub>i</sub>) ) / ( Maks(x<sub>i</sub>) &minus; Min(x<sub>i</sub>) )</div>
        <div>Cost:&nbsp; u<sub>i</sub>(x) = ( Maks(x<sub>i</sub>) &minus; x<sub>ij</sub> ) / ( Maks(x<sub>i</sub>) &minus; Min(x<sub>i</sub>) )</div>
    </div>
    <p class="keterangan">
        Seluruh nilai kriteria diubah menjadi nilai utilitas pada rentang 0 sampai 1,
        sehingga kriteria dengan satuan dan skala berbeda dapat dibandingkan secara setara.
        Baris Maks dan Min di bawah tabel adalah nilai asli sebelum normalisasi yang dipakai pada rumus di atas.
    </p>
    <p class="redup small d-md-none no-cetak"><i class="bi bi-arrow-left-right me-1"></i>Geser tabel ke samping untuk melihat semua kolom.</p>
    <div class="table-responsive">
    <table class="table table-hover tabel-matriks">
        <thead>
            <tr>
                <th style="width:80px">Kode</th><th>Nama Karyawan</th>
                <?php foreach ($kriteria as $k): ?>
                    <th class="text-center" title="<?= e($k['nama']) ?>"><?= e($k['kode']) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($alternatif as $a): ?>
            <tr>
                <td><span class="kode"><?= e($a['kode']) ?></span></td>
                <td class="text-nowrap"><?= e($a['nama']) ?></td>
                <?php foreach ($kriteria as $k): ?>
                    <td class="angka"><?= fmt($utilitas[$a['id']][$k['id']], 4) ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
        <?php foreach (['max' => ['Maks', 'Nilai asli tertinggi'], 'min' => ['Min', 'Nilai asli terendah']] as $jenisBatas => [$label, $ket]): ?>
            <tr>
                <td class="text-center"><?= $label ?></td>
                <td class="text-nowrap"><?= $ket ?></td>
                <?php foreach ($kriteria as $k): ?>
                    <td class="angka"><?= rtrim(rtrim(fmt($batas[$k['id']][$jenisBatas], 2), '0'), ',') ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tfoot>
    </table>
    </div>
</div>
</div>

<!-- ============ TAHAP 3 ============ -->
<div class="tab-pane fade" id="tahap-3" role="tabpanel" aria-labelledby="tab-3" tabindex="0">
<div class="kartu">
    <h2>Tahap 3. Perhitungan Nilai Utilitas Total U(x)</h2>
    <div class="rumus">U(x) = &Sigma; ( w<sub>j</sub> &times; u<sub>i</sub>(x) )</div>
    <p class="keterangan">
        Setiap nilai utilitas dikalikan dengan bobot kriteria, kemudian seluruh hasil perkaliannya dijumlahkan.
        Alternatif dengan nilai U(x) tertinggi menjadi karyawan terbaik yang direkomendasikan sistem.
    </p>
    <p class="redup small d-md-none no-cetak"><i class="bi bi-arrow-left-right me-1"></i>Geser tabel ke samping untuk melihat semua kolom.</p>
    <div class="table-responsive">
    <table class="table table-hover tabel-matriks akhir-tetap">
        <thead>
            <tr>
                <th style="width:80px">Kode</th><th>Nama Karyawan</th>
                <?php foreach ($kriteria as $k): ?>
                    <th class="text-center" title="Bobot <?= fmt((float) $k['bobot'], 2) ?>">w&times;u (<?= e($k['kode']) ?>)</th>
                <?php endforeach; ?>
                <th class="text-center">U(x)</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($hasil as $h): ?>
            <tr <?= $h['peringkat'] === 1 ? 'class="juara"' : '' ?>>
                <td><span class="kode"><?= e($h['kode']) ?></span></td>
                <td class="text-nowrap"><?= e($h['nama']) ?></td>
                <?php foreach ($kriteria as $k): ?>
                    <td class="angka"><?= fmt($h['rincian'][$k['id']]['kontribusi'], 4) ?></td>
                <?php endforeach; ?>
                <td class="angka"><strong><?= fmt($h['total'], 4) ?></strong></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <div class="text-end mt-3 no-cetak">
        <a href="hasil.php" class="btn btn-primary">Lihat Hasil dan Peringkat <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
</div>
</div>

</div>
<?php endif; ?>

<?php require __DIR__ . '/../templates/footer.php'; ?>
