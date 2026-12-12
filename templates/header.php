<?php
/** Bagian atas setiap halaman: sidebar menu, judul, dan identitas pengguna. */
$halaman = $halaman ?? '';

// Akun yang sudah dihapus lewat Kelola Admin langsung dikeluarkan; nama selalu mengikuti data terbaru
require_once __DIR__ . '/../lib/akses.php';
$akun = ambil_akun($koneksi, (int) $_SESSION['user_id']);
if (!$akun) {
    header('Location: ../auth/logout.php');
    exit;
}
$_SESSION['nama'] = $akun['nama'];

$menu = [
    'Ringkasan'   => ['dashboard' => ['Dashboard', 'bi-grid-fill']],
    'Data'        => [
        'kriteria'  => ['Data Kriteria', 'bi-funnel-fill'],
        'karyawan'  => ['Data Karyawan', 'bi-people-fill'],
        'penilaian' => ['Input Penilaian', 'bi-clipboard2-check-fill'],
    ],
    'Perhitungan' => [
        'proses' => ['Proses MAUT', 'bi-calculator-fill'],
        'hasil'  => ['Hasil & Peringkat', 'bi-award-fill'],
    ],
];
if ($akun['role'] === 'super') {
    $menu['Pengaturan'] = ['admin' => ['Kelola Admin', 'bi-person-fill-gear']];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? 'SPK MAUT') ?> &mdash; SPK Karyawan Terbaik</title>
<link rel="stylesheet" href="../assets/vendor/bootstrap/bootstrap.min.css">
<link rel="stylesheet" href="../assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
<style>@view-transition { navigation: auto; }</style>
</head>
<body>

<aside class="sisi offcanvas-lg offcanvas-start" tabindex="-1" id="menu-sisi" aria-label="Menu utama">
    <div class="sisi-merek">
        <span class="logo"><i class="bi bi-person-fill"></i></span>
        <div><strong>SPK Karyawan Terbaik</strong><small>Metode MAUT</small></div>
        <button type="button" class="btn-close btn-close-white ms-auto d-lg-none" data-bs-dismiss="offcanvas"
                data-bs-target="#menu-sisi" aria-label="Tutup menu"></button>
    </div>
    <nav class="nav flex-column">
        <?php foreach ($menu as $grup => $isiGrup): ?>
            <div class="judul-grup"><?= e($grup) ?></div>
            <?php foreach ($isiGrup as $kunci => [$label, $ikon]): ?>
                <a href="<?= $kunci ?>.php" class="nav-link <?= $halaman === $kunci ? 'active' : '' ?>"
                   <?= $halaman === $kunci ? 'aria-current="page"' : '' ?>>
                    <span class="ikon-menu"><i class="bi <?= $ikon ?>"></i></span><?= e($label) ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
</aside>

<div class="wadah">
<header class="atas">
    <button class="btn btn-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#menu-sisi"
            aria-controls="menu-sisi" aria-label="Buka menu"><i class="bi bi-list"></i></button>
    <div class="me-auto">
        <h1><?= e($judul ?? 'SPK MAUT') ?></h1>
        <small class="d-none d-md-block">Studi Kasus: <?= APP_STUDI_KASUS ?></small>
    </div>
    <div class="dropdown akun">
        <button class="akun-tombol" type="button" data-bs-toggle="dropdown" data-bs-offset="0,10"
                aria-expanded="false" aria-label="Menu pengguna">
            <span class="avatar"><i class="bi bi-person-fill"></i></span>
            <span class="akun-nama d-none d-sm-inline"><?= e($_SESSION['nama'] ?? '-') ?></span>
            <i class="bi bi-chevron-down panah"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-end">
            <div class="akun-info">
                <span class="avatar"><i class="bi bi-person-fill"></i></span>
                <div><strong><?= e($_SESSION['nama'] ?? '-') ?></strong><small class="redup"><?= DAFTAR_ROLE[$akun['role']] ?></small></div>
            </div>
            <a class="dropdown-item" href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i>Keluar</a>
        </div>
    </div>
</header>

<main>
<?php if (!empty($pesan)): ?>
    <?php if (($jenis ?? 'ok') === 'ok'): ?>
        <div id="notifikasi" data-pesan="<?= e($pesan) ?>" hidden></div>
        <noscript><div class="alert alert-success"><?= e($pesan) ?></div></noscript>
    <?php else: ?>
        <div class="alert alert-danger alert-dismissible" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i><?= e($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>
<?php endif; ?>
