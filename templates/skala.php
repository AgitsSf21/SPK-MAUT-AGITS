<?php
/**
 * Daftar skala penilaian (benefit dan cost), dipakai di halaman Kriteria dan Input Penilaian.
 * Butuh: $kriteria (daftar kriteria) dan lib/skala.php.
 * $semuaSifat = true menampilkan kedua skala walaupun belum ada kriteria dengan sifat tersebut.
 */
$semuaSifat = $semuaSifat ?? false;
$judulSkala = [
    'benefit' => ['Kriteria Benefit', 'nilai 1–100, makin besar makin baik'],
    'cost'    => ['Kriteria Cost', 'jumlah kejadian per 3 bulan, makin sedikit makin baik'],
];
?>
<div class="skala">
    <?php foreach (['benefit', 'cost'] as $sifat):
        $kode = array_column(array_filter($kriteria, static fn(array $k): bool => $k['sifat'] === $sifat), 'kode');
        if (!$kode && !$semuaSifat) continue; ?>
        <div>
            <h3>
                <?= $judulSkala[$sifat][0] ?>
                (<?= $kode ? e(implode(', ', $kode)) : 'belum ada' ?>)
                <small>&middot; <?= $judulSkala[$sifat][1] ?></small>
            </h3>
            <?php foreach (SKALA_NILAI[$sifat] as [, $tingkat, $kategori, $rentang]): ?>
                <div class="baris-skala"><span class="kat k<?= $tingkat ?>"><?= $kategori ?></span><span><?= $rentang ?></span></div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
