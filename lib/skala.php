<?php
/**
 * lib/skala.php
 * Skala kategori nilai (Sangat Baik ... Sangat Kurang Baik) sebagai panduan membaca nilai.
 * Hanya keterangan: tidak memengaruhi perhitungan MAUT di lib/maut.php.
 *
 * Tiap baris: [batas, tingkat 5..1, kategori, keterangan rentang]
 *   benefit (nilai 1-100)     : kategori dipakai bila nilai > batas
 *   cost (jumlah kejadian)    : kategori dipakai bila nilai <= batas
 */
const SKALA_NILAI = [
    'benefit' => [
        [90, 5, 'Sangat Baik', '91 – 100'],
        [80, 4, 'Baik', '81 – 90'],
        [70, 3, 'Cukup Baik', '71 – 80'],
        [60, 2, 'Kurang Baik', '61 – 70'],
        [PHP_INT_MIN, 1, 'Sangat Kurang Baik', '≤ 60'],
    ],
    'cost' => [
        [0, 5, 'Sangat Baik', '0 kali'],
        [1, 4, 'Baik', '1 kali'],
        [2, 3, 'Cukup Baik', '2 kali'],
        [3, 2, 'Kurang Baik', '3 kali'],
        [PHP_INT_MAX, 1, 'Sangat Kurang Baik', '≥ 4 kali'],
    ],
];

/** Mengembalikan [tingkat, kategori] untuk sebuah nilai sesuai sifat kriterianya. */
function skala_kategori(float $nilai, string $sifat): array
{
    $sifat = $sifat === 'cost' ? 'cost' : 'benefit';
    foreach (SKALA_NILAI[$sifat] as [$batas, $tingkat, $kategori]) {
        if ($sifat === 'cost' ? $nilai <= $batas : $nilai > $batas) {
            return [$tingkat, $kategori];
        }
    }
    return [1, 'Sangat Kurang Baik'];
}
