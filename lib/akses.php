<?php
/**
 * lib/akses.php
 * Hak akses pengguna.
 *   super : seluruh menu, termasuk Kelola Admin
 *   admin : seluruh menu kecuali Kelola Admin
 */

const DAFTAR_ROLE = ['super' => 'Super Admin', 'admin' => 'Admin'];

/** Mengambil nama dan role terbaru langsung dari database; null bila akun sudah dihapus. */
function ambil_akun(mysqli $koneksi, int $id): ?array
{
    try {
        $stmt = $koneksi->prepare('SELECT nama, role FROM users WHERE id = ?');
    } catch (mysqli_sql_exception $galat) {
        if ($galat->getCode() !== 1054) { // 1054: kolom tidak ditemukan
            throw $galat;
        }
        pasang_kolom_role($koneksi);
        $stmt = $koneksi->prepare('SELECT nama, role FROM users WHERE id = ?');
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $akun = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $akun ?: null;
}

/**
 * Melengkapi database versi lama yang belum memiliki kolom role. Hanya berjalan sekali.
 * Akun "agits" menjadi Super Admin; bila tidak ada, akun yang paling awal dibuat.
 */
function pasang_kolom_role(mysqli $koneksi): void
{
    try {
        $koneksi->query("ALTER TABLE users ADD role ENUM('super','admin') NOT NULL DEFAULT 'admin'");
    } catch (mysqli_sql_exception $galat) {
        if ($galat->getCode() !== 1060) { // 1060: kolom sudah dipasang oleh permintaan lain
            throw $galat;
        }
    }
    $koneksi->query("UPDATE users SET role = 'super' ORDER BY username = 'agits' DESC, id LIMIT 1");
}

/** Hanya Super Admin yang boleh melanjutkan; pengguna lain diarahkan ke dashboard. */
function wajib_super(mysqli $koneksi): void
{
    $akun = ambil_akun($koneksi, (int) $_SESSION['user_id']);
    if (!$akun || $akun['role'] !== 'super') {
        header('Location: dashboard.php');
        exit;
    }
}
