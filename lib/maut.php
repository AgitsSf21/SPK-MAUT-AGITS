<?php
/**
 * lib/maut.php
 * Inti perhitungan metode Multi-Attribute Utility Theory (MAUT).
 *
 * Seluruh rumus MAUT dikumpulkan pada satu berkas ini agar terpisah dari
 * tampilan (HTML), sehingga alur perhitungannya mudah ditelusuri.
 *
 * Tahapan metode MAUT:
 *   (1) Normalisasi nilai setiap kriteria menjadi nilai utilitas 0..1
 *       Benefit : u = (x - min) / (max - min)
 *       Cost    : u = (max - x) / (max - min)
 *   (2) Agregasi aditif: U(x) = sigma ( w_j * u_j(x) )
 */

/**
 * Mencari nilai minimum dan maksimum setiap kriteria dari seluruh alternatif.
 *
 * @param array $kriteria   daftar kriteria (tiap item memiliki 'id')
 * @param array $penilaian  matriks nilai: $penilaian[id_alternatif][id_kriteria] = nilai
 * @return array            $batas[id_kriteria] = ['min' => float, 'max' => float]
 */
function maut_batas_nilai(array $kriteria, array $penilaian): array
{
    $batas = [];

    foreach ($kriteria as $k) {
        $idK    = (int) $k['id'];
        $kolom  = [];

        foreach ($penilaian as $barisNilai) {
            if (isset($barisNilai[$idK])) {
                $kolom[] = (float) $barisNilai[$idK];
            }
        }

        $batas[$idK] = [
            'min' => $kolom ? min($kolom) : 0.0,
            'max' => $kolom ? max($kolom) : 0.0,
        ];
    }

    return $batas;
}

/**
 * Langkah 1 - menghitung matriks nilai utilitas (normalisasi linear).
 *
 * @return array $utilitas[id_alternatif][id_kriteria] = nilai utilitas 0..1
 */
function maut_matriks_utilitas(array $kriteria, array $alternatif, array $penilaian): array
{
    $batas    = maut_batas_nilai($kriteria, $penilaian);
    $utilitas = [];

    foreach ($alternatif as $a) {
        $idA = (int) $a['id'];

        foreach ($kriteria as $k) {
            $idK   = (int) $k['id'];
            $nilai = (float) ($penilaian[$idA][$idK] ?? 0);
            $min   = $batas[$idK]['min'];
            $max   = $batas[$idK]['max'];
            $range = $max - $min;

            if ($range == 0.0) {
                // Seluruh alternatif bernilai sama pada kriteria ini,
                // sehingga kriteria tersebut tidak membedakan alternatif.
                $u = 1.0;
            } elseif (strtolower($k['sifat']) === 'cost') {
                $u = ($max - $nilai) / $range;   // semakin kecil semakin baik
            } else {
                $u = ($nilai - $min) / $range;   // benefit: semakin besar semakin baik
            }

            $utilitas[$idA][$idK] = $u;
        }
    }

    return $utilitas;
}

/**
 * Langkah 2 - menghitung nilai utilitas total U(x) lalu mengurutkan peringkat.
 *
 * @return array daftar hasil, sudah terurut dari U(x) tertinggi,
 *               tiap item: id, kode, nama, rincian[], total, peringkat
 */
function maut_hitung(array $kriteria, array $alternatif, array $penilaian): array
{
    $utilitas = maut_matriks_utilitas($kriteria, $alternatif, $penilaian);
    $hasil    = [];

    foreach ($alternatif as $a) {
        $idA     = (int) $a['id'];
        $total   = 0.0;
        $rincian = [];

        foreach ($kriteria as $k) {
            $idK   = (int) $k['id'];
            $bobot = (float) $k['bobot'];
            $u     = (float) ($utilitas[$idA][$idK] ?? 0);

            $kontribusi = $bobot * $u;
            $total     += $kontribusi;

            $rincian[$idK] = [
                'utilitas'   => $u,
                'bobot'      => $bobot,
                'kontribusi' => $kontribusi,
            ];
        }

        $hasil[] = [
            'id'      => $idA,
            'kode'    => $a['kode'],
            'nama'    => $a['nama'],
            'rincian' => $rincian,
            'total'   => $total,
        ];
    }

    // Urutkan menurun berdasarkan nilai utilitas total
    usort($hasil, static fn(array $x, array $y): int => $y['total'] <=> $x['total']);

    // Beri nomor peringkat (nilai total yang sama mendapat peringkat sama)
    $peringkat    = 0;
    $urutan       = 0;
    $totalSebelum = null;

    foreach ($hasil as $i => $baris) {
        $urutan++;
        $nilaiBulat = round($baris['total'], 6);

        if ($totalSebelum === null || $nilaiBulat !== $totalSebelum) {
            $peringkat    = $urutan;
            $totalSebelum = $nilaiBulat;
        }

        $hasil[$i]['peringkat'] = $peringkat;
    }

    return $hasil;
}

/** Menjumlahkan seluruh bobot kriteria (seharusnya bernilai 1,00). */
function maut_total_bobot(array $kriteria): float
{
    return array_sum(array_map(static fn(array $k): float => (float) $k['bobot'], $kriteria));
}
