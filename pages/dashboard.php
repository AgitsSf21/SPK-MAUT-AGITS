<?php
/** Halaman Dashboard: ringkasan data dan peringkat terkini. */
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../lib/maut.php';
wajib_login();

$kriteria   = $koneksi->query('SELECT * FROM kriteria ORDER BY kode')->fetch_all(MYSQLI_ASSOC);
$alternatif = $koneksi->query('SELECT * FROM alternatif ORDER BY id')->fetch_all(MYSQLI_ASSOC);

$penilaian = [];
$terisi    = 0;
$baris = $koneksi->query('SELECT alternatif_id, kriteria_id, nilai FROM penilaian');
while ($r = $baris->fetch_assoc()) {
    $penilaian[(int) $r['alternatif_id']][(int) $r['kriteria_id']] = (float) $r['nilai'];
    $terisi += (float) $r['nilai'] > 0 ? 1 : 0;
    $nolCost[(int) $r['kriteria_id']] = ($nolCost[(int) $r['kriteria_id']] ?? 0) + ((float) $r['nilai'] > 0 ? 0 : 1);
}

$siap        = $kriteria && $alternatif;
$hasil       = $siap ? maut_hitung($kriteria, $alternatif, $penilaian) : [];
$totalBobot  = maut_total_bobot($kriteria);
$bobotPas    = abs($totalBobot - 1.0) <= 0.0001;
// Nilai 0 pada kriteria cost (misalnya 0 kali terlambat) dihitung sudah terisi
foreach ($kriteria as $k) {
    if ($k['sifat'] === 'cost') {
        $terisi += $nolCost[(int) $k['id']] ?? 0;
    }
}
$belumTerisi = count($kriteria) * count($alternatif) - $terisi;
$pakaiGrafik = $siap;
$dataGrafik  = array_map(static fn(array $h): array => [
    'kode' => $h['kode'], 'nama' => $h['nama'], 'total' => $h['total'], 'peringkat' => $h['peringkat'],
], $hasil);

// Daftar periksa: [sudah beres?, teks beres, teks belum, halaman perbaikan]
$cek = [
    [$kriteria && $bobotPas, 'Total bobot tepat 1,00', 'Total bobot belum 1,00', 'kriteria.php'],
    [(bool) $alternatif, 'Data karyawan tersedia', 'Belum ada data karyawan', 'karyawan.php'],
    [$siap && $belumTerisi === 0, 'Semua nilai sudah diisi', $siap ? $belumTerisi . ' nilai belum diisi' : 'Nilai belum dapat diisi', 'penilaian.php'],
];

$judul   = 'Dashboard';
$halaman = 'dashboard';
require __DIR__ . '/../templates/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="kartu kartu-angka">
        <span class="ikon"><i class="bi bi-people"></i></span>
        <div><div class="label">Karyawan dinilai</div><div class="angka" data-hitung="<?= count($alternatif) ?>"><?= count($alternatif) ?></div></div>
    </div></div>
    <div class="col-6 col-xl-3"><div class="kartu kartu-angka">
        <span class="ikon"><i class="bi bi-sliders"></i></span>
        <div><div class="label">Kriteria</div><div class="angka" data-hitung="<?= count($kriteria) ?>"><?= count($kriteria) ?></div></div>
    </div></div>
    <div class="col-6 col-xl-3"><div class="kartu kartu-angka">
        <span class="ikon"><i class="bi bi-pie-chart"></i></span>
        <div><div class="label">Total bobot</div><div class="angka" data-hitung="<?= $totalBobot ?>" data-desimal="<?= $bobotPas ? 2 : 4 ?>"><?= fmt($totalBobot, $bobotPas ? 2 : 4) ?></div></div>
    </div></div>
    <div class="col-6 col-xl-3"><div class="kartu kartu-angka">
        <span class="ikon"><i class="bi bi-trophy"></i></span>
        <div><div class="label">Karyawan terbaik</div><div class="angka nama"><?= $hasil ? e($hasil[0]['nama']) : '-' ?></div></div>
    </div></div>
</div>

<div class="row g-4">
    <div class="col-xl-8"><div class="kartu h-100 mb-0">
        <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
            <h2>Peringkat Nilai Utilitas</h2>
            <a href="hasil.php" class="text-decoration-none text-nowrap">Lihat detail <i class="bi bi-arrow-right"></i></a>
        </div>
        <?php if ($siap): ?>
    <div class="grafik">
        <canvas id="grafik-peringkat" role="img" aria-label="Grafik batang nilai utilitas setiap karyawan"
                data-hasil="<?= e(json_encode($dataGrafik)) ?>"></canvas>
    </div>
        <?php else: ?>
            <p class="redup mb-0">Belum ada peringkat. Isi data kriteria dan karyawan terlebih dahulu.</p>
        <?php endif; ?>
    </div></div>
    <div class="col-xl-4"><div class="kartu h-100 mb-0">
        <h2 class="mb-3">Kelengkapan Data</h2>
        <?php foreach ($cek as [$beres, $teksBeres, $teksBelum, $tautan]): ?>
            <div class="d-flex align-items-center gap-2 mb-3">
                <i class="bi <?= $beres ? 'bi-check-circle-fill text-success' : 'bi-exclamation-circle-fill text-danger' ?> fs-5"></i>
                <span class="me-auto"><?= $beres ? $teksBeres : $teksBelum ?></span>
                <?php if (!$beres): ?><a href="<?= $tautan ?>" class="btn btn-sm btn-outline-secondary">Perbaiki</a><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <p class="redup small mb-0">Peringkat dihitung ulang otomatis setiap kali data diubah.</p>
    </div></div>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>
