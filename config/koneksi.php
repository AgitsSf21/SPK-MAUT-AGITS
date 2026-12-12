<?php
/**
 * Konfigurasi koneksi database
 * Sistem Pendukung Keputusan Pemilihan Karyawan Terbaik - Metode MAUT
 *
 * Pengaturan bawaan di bawah ini sudah sesuai dengan Laragon.
 * Jika password root MySQL Anda tidak kosong, ubah DB_PASS.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'spk_maut');

define('APP_NAMA',       'Sistem Pendukung Keputusan Pemilihan Karyawan Terbaik');
define('APP_METODE',     'Metode Multi-Attribute Utility Theory (MAUT)');
define('APP_STUDI_KASUS', 'PT X');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $koneksi->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    die(
        '<div style="font-family:Segoe UI,sans-serif;max-width:640px;margin:60px auto;padding:24px;'
        . 'border:1px solid #e2e8f0;border-radius:8px;line-height:1.6">'
        . '<h2 style="margin-top:0;color:#b91c1c">Koneksi database gagal</h2>'
        . '<p>Pesan sistem: <code>' . htmlspecialchars($e->getMessage()) . '</code></p>'
        . '<p>Periksa kembali hal berikut:</p><ol>'
        . '<li>Apache dan MySQL pada Laragon sudah dijalankan (tombol <b>Start All</b>).</li>'
        . '<li>Database <b>spk_maut</b> sudah di-import dari berkas <code>database/spk_maut.sql</code>.</li>'
        . '<li>Username dan password MySQL pada berkas <code>config/koneksi.php</code> sudah benar.</li>'
        . '</ol></div>'
    );
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Format angka gaya Indonesia (koma sebagai pemisah desimal). */
function fmt(float $angka, int $desimal = 4): string
{
    return number_format($angka, $desimal, ',', '.');
}

/** Pastikan pengguna sudah login sebelum membuka halaman. */
function wajib_login(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: ../auth/login.php');
        exit;
    }
}

function e(?string $teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}
