<?php
/** Halaman Kelola Admin (khusus Super Admin): tambah, ubah, ganti password, dan hapus akun. */
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../lib/akses.php';
wajib_login();
wajib_super($koneksi);

const PANJANG_PASSWORD_MIN = 8;

$idSaya = (int) $_SESSION['user_id'];
$_SESSION['token'] = $_SESSION['token'] ?? bin2hex(random_bytes(32));

/** Mengembalikan pesan kesalahan, atau null bila username dan nama sudah benar. */
function periksa_identitas(string $username, string $nama): ?string
{
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
        return 'Username harus 3-50 karakter, hanya huruf, angka, titik, garis bawah, atau tanda hubung.';
    }
    if ($nama === '' || strlen($nama) > 100) {
        return 'Nama wajib diisi, maksimal 100 karakter.';
    }
    return null;
}

/** Mengembalikan pesan kesalahan, atau null bila password sudah benar. */
function periksa_password(string $password, string $ulangi): ?string
{
    if (strlen($password) < PANJANG_PASSWORD_MIN || strlen($password) > 72) {
        return 'Password harus ' . PANJANG_PASSWORD_MIN . '-72 karakter.';
    }
    return $password === $ulangi ? null : 'Ulangi password tidak sama dengan password baru.';
}

$pesan    = $_SESSION['pesan_admin'] ?? '';
$jenis    = 'ok';
$aksi     = '';
$username = '';
$nama     = '';
$role     = 'admin';
unset($_SESSION['pesan_admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi     = (string) ($_POST['aksi'] ?? '');
    $id       = (int) ($_POST['id'] ?? 0);
    $username = trim((string) ($_POST['username'] ?? ''));
    $nama     = trim((string) ($_POST['nama'] ?? ''));
    $role     = ($_POST['role'] ?? '') === 'super' ? 'super' : 'admin';
    $password = (string) ($_POST['password'] ?? '');
    $ulangi   = (string) ($_POST['ulangi'] ?? '');
    $sukses   = '';
    $salah    = null;

    try {
        if (!hash_equals($_SESSION['token'], (string) ($_POST['token'] ?? ''))) {
            $salah = 'Sesi formulir sudah tidak berlaku. Silakan coba lagi.';
        } elseif ($aksi === 'tambah') {
            $salah = periksa_identitas($username, $nama) ?? periksa_password($password, $ulangi);
            if ($salah === null) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $koneksi->prepare('INSERT INTO users (username, password, nama, role) VALUES (?, ?, ?, ?)');
                $stmt->bind_param('ssss', $username, $hash, $nama, $role);
                $stmt->execute();
                $sukses = 'Admin ' . $username . ' berhasil ditambahkan dan sudah bisa login.';
            }
        } elseif ($aksi === 'ubah') {
            $salah = periksa_identitas($username, $nama);
            if ($salah === null) {
                // Role sendiri tidak dapat diturunkan, sehingga selalu tersisa minimal satu Super Admin
                $role = $id === $idSaya ? 'super' : $role;
                $stmt = $koneksi->prepare('UPDATE users SET username = ?, nama = ?, role = ? WHERE id = ?');
                $stmt->bind_param('sssi', $username, $nama, $role, $id);
                $stmt->execute();
                $sukses = 'Data admin berhasil diperbarui.';
            }
        } elseif ($aksi === 'password') {
            $salah = periksa_password($password, $ulangi);
            if ($salah === null) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $koneksi->prepare('UPDATE users SET password = ? WHERE id = ?');
                $stmt->bind_param('si', $hash, $id);
                $stmt->execute();
                $sukses = $stmt->affected_rows > 0 ? 'Password berhasil diganti.' : '';
                $salah  = $sukses === '' ? 'Akun tidak ditemukan.' : null;
            }
        } elseif ($aksi === 'hapus') {
            // Akun sendiri tidak dapat dihapus, sehingga selalu tersisa minimal satu Super Admin
            if ($id === $idSaya) {
                $salah = 'Akun yang sedang Anda pakai tidak dapat dihapus.';
            } else {
                $stmt = $koneksi->prepare('DELETE FROM users WHERE id = ?');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $sukses = 'Akun admin berhasil dihapus.';
            }
        }
    } catch (mysqli_sql_exception $e) {
        $salah = $e->getCode() === 1062
            ? 'Username "' . $username . '" sudah dipakai. Gunakan username lain.'
            : 'Data gagal disimpan. Silakan coba lagi.';
    }

    if ($salah === null && $sukses !== '') {
        // Dialihkan agar data tidak terkirim ulang saat halaman dimuat ulang
        $_SESSION['pesan_admin'] = $sukses;
        header('Location: admin.php');
        exit;
    }
    $pesan = (string) $salah;
    $jenis = 'salah';
}

$daftar      = $koneksi->query('SELECT id, username, nama, role FROM users ORDER BY role, nama, id')->fetch_all(MYSQLI_ASSOC);
$gagalTambah = $aksi === 'tambah';

$judul   = 'Kelola Admin';
$halaman = 'admin';
require __DIR__ . '/../templates/header.php';
?>

<div class="kartu">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h2>Akun Admin</h2>
            <div class="redup"><strong>Super Admin</strong> bisa membuka semua menu. <strong>Admin</strong> bisa semuanya kecuali Kelola Admin.</div>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-tambah">
            <i class="bi bi-person-plus me-1"></i>Tambah Admin
        </button>
    </div>

    <table class="table tabel-admin">
        <thead><tr><th>Akun</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($daftar as $u): ?>
            <tr>
                <td>
                    <div class="d-flex align-items-center gap-3">
                        <span class="avatar"><i class="bi bi-person-fill"></i></span>
                        <div class="admin-nama">
                            <strong><?= e($u['nama']) ?></strong>
                            <?php if ((int) $u['id'] === $idSaya): ?><span class="badge text-bg-success ms-1">Anda</span><?php endif; ?>
                            <div class="redup"><?= e($u['username']) ?> &middot; <span class="role-<?= $u['role'] ?>"><?= DAFTAR_ROLE[$u['role']] ?></span></div>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal-ubah"
                                data-role="<?= $u['role'] ?>" <?= (int) $u['id'] === $idSaya ? 'data-sendiri' : '' ?>
                                data-id="<?= $u['id'] ?>" data-username="<?= e($u['username']) ?>" data-nama="<?= e($u['nama']) ?>"
                                aria-label="Ubah data <?= e($u['nama']) ?>"><i class="bi bi-pencil"></i><span>Ubah</span></button>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal-password"
                                data-id="<?= $u['id'] ?>" data-username="<?= e($u['username']) ?>" data-nama="<?= e($u['nama']) ?>"
                                aria-label="Ganti password <?= e($u['nama']) ?>"><i class="bi bi-key"></i><span>Password</span></button>
                        <?php if ((int) $u['id'] !== $idSaya): ?>
                        <form method="post" action="admin.php"
                              data-konfirmasi="<?= e($u['nama']) ?> (<?= e($u['username']) ?>) tidak akan bisa login lagi.">
                            <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Hapus <?= e($u['nama']) ?>"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
// Tiga formulir pop-up: [judul, tombol, isi identitas?, isi password?]
$formulir = [
    'tambah'   => ['Tambah Admin', 'Tambah', true, true],
    'ubah'     => ['Ubah Data Admin', 'Simpan', true, false],
    'password' => ['Ganti Password', 'Ganti Password', false, true],
];
// Teks konfirmasi sebelum formulir dikirim: [judul, keterangan]
$konfirmasiSimpan = [
    'tambah'   => ['Tambah admin ini?', 'Akun baru dapat langsung dipakai untuk login.'],
    'ubah'     => ['Simpan perubahan data admin?', 'Nama, username, dan role akun akan diperbarui.'],
    'password' => ['Ganti password akun ini?', 'Password lama tidak bisa dipakai lagi setelah diganti.'],
];
foreach ($formulir as $kunci => [$judulForm, $tombol, $adaIdentitas, $adaPassword]):
    $isiUlang = $kunci === 'tambah' && $gagalTambah;
?>
<div class="modal fade" id="modal-<?= $kunci ?>" tabindex="-1" aria-labelledby="judul-<?= $kunci ?>" aria-hidden="true"
     <?= $isiUlang ? 'data-buka' : '' ?>>
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="admin.php" class="modal-content"
              data-simpan="<?= $konfirmasiSimpan[$kunci][0] ?>" data-simpan-teks="<?= $konfirmasiSimpan[$kunci][1] ?>">
            <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
            <input type="hidden" name="aksi" value="<?= $kunci ?>">
            <?php if ($kunci !== 'tambah'): ?><input type="hidden" name="id" value=""><?php endif; ?>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="judul-<?= $kunci ?>"><?= $judulForm ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <?php if ($isiUlang): ?><div class="alert alert-danger py-2"><?= e($pesan) ?></div><?php endif; ?>
                <?php if ($kunci === 'password'): ?>
                    <p class="redup">Password baru untuk <strong data-isi-nama></strong>.</p>
                <?php endif; ?>
                <?php if ($adaIdentitas): ?>
                    <label class="form-label" for="nama-<?= $kunci ?>">Nama</label>
                    <input type="text" class="form-control mb-3" id="nama-<?= $kunci ?>" name="nama" maxlength="100" placeholder="Nama lengkap"
                           value="<?= $isiUlang ? e($nama) : '' ?>" required>
                    <label class="form-label" for="username-<?= $kunci ?>">Username</label>
                    <input type="text" class="form-control" id="username-<?= $kunci ?>" name="username" minlength="3" maxlength="50"
                           pattern="[A-Za-z0-9._\-]+" title="Huruf, angka, titik, garis bawah, atau tanda hubung, tanpa spasi"
                           autocomplete="off" autocapitalize="none" placeholder="Tanpa spasi"
                           value="<?= $isiUlang ? e($username) : '' ?>" required>
                    <div class="mt-3" data-pilih-role>
                        <label class="form-label" for="role-<?= $kunci ?>">Role</label>
                        <select class="form-select" id="role-<?= $kunci ?>" name="role">
                            <?php foreach (array_reverse(DAFTAR_ROLE) as $nilai => $label): ?>
                                <option value="<?= $nilai ?>" <?= $isiUlang && $role === $nilai ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <?php if ($adaPassword): ?>
                    <label class="form-label <?= $adaIdentitas ? 'mt-3' : '' ?>" for="password-<?= $kunci ?>">Password</label>
                    <input type="password" class="form-control mb-3" id="password-<?= $kunci ?>" name="password" autocomplete="new-password"
                           minlength="<?= PANJANG_PASSWORD_MIN ?>" maxlength="72" placeholder="Minimal <?= PANJANG_PASSWORD_MIN ?> karakter" required>
                    <label class="form-label" for="ulangi-<?= $kunci ?>">Ulangi Password</label>
                    <input type="password" class="form-control" id="ulangi-<?= $kunci ?>" name="ulangi" autocomplete="new-password"
                           maxlength="72" placeholder="Ketik password yang sama" required>
                    <div class="form-check mt-3">
                        <input class="form-check-input" type="checkbox" id="tampil-<?= $kunci ?>" data-tampil-password>
                        <label class="form-check-label" for="tampil-<?= $kunci ?>">Tampilkan password</label>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><?= $tombol ?></button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>

<?php require __DIR__ . '/../templates/footer.php'; ?>
