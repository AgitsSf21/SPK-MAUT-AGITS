<?php
require_once __DIR__ . '/../config/koneksi.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ../pages/dashboard.php');
    exit;
}

$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $koneksi->prepare('SELECT id, username, password, nama FROM users WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama']    = $user['nama'];
        header('Location: ../pages/dashboard.php');
        exit;
    }

    $pesan = 'Username atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login &mdash; SPK Karyawan Terbaik</title>
<link rel="stylesheet" href="../assets/vendor/bootstrap/bootstrap.min.css">
<link rel="stylesheet" href="../assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
<style>@view-transition { navigation: auto; }</style>
</head>
<body>

<div class="login">
    <div class="login-kartu">
        <section class="login-info">
            <div class="login-merek">
                <span class="logo"><i class="bi bi-person-fill"></i></span>
                <span><strong>SPK Karyawan Terbaik</strong><small>Metode MAUT</small></span>
            </div>

            <div class="login-podium" aria-hidden="true">
                <div class="p2"><span><i class="bi bi-person-fill"></i></span><b>2</b></div>
                <div class="p1"><i class="bi bi-trophy-fill piala"></i><span><i class="bi bi-person-fill"></i></span><b>1</b></div>
                <div class="p3"><span><i class="bi bi-person-fill"></i></span><b>3</b></div>
            </div>

            <div class="login-judul">
                <h1><?= APP_NAMA ?></h1>
                <p><?= APP_METODE ?><br>Studi Kasus: <?= APP_STUDI_KASUS ?></p>
            </div>
        </section>

        <section class="login-form">
            <h2>Selamat datang</h2>
            <p class="redup mb-4">Masuk untuk mengelola penilaian karyawan.</p>

            <?php if ($pesan): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 py-2" role="alert">
                    <i class="bi bi-exclamation-circle"></i><span><?= e($pesan) ?></span>
                </div>
            <?php endif; ?>

            <form method="post">
                <label class="form-label" for="username">Username</label>
                <div class="isian-ikon mb-3">
                    <i class="bi bi-person"></i>
                    <input type="text" class="form-control" id="username" name="username" value="<?= e($username ?? '') ?>"
                           placeholder="Masukkan username" autocomplete="username" autocapitalize="none" required <?= $pesan ? '' : 'autofocus' ?>>
                </div>

                <label class="form-label" for="password">Password</label>
                <div class="isian-ikon mb-4">
                    <i class="bi bi-lock"></i>
                    <input type="password" class="form-control" id="password" name="password"
                           placeholder="Masukkan password" autocomplete="current-password" required <?= $pesan ? 'autofocus' : '' ?>>
                    <button type="button" id="lihat-password" aria-label="Lihat password"><i class="bi bi-eye"></i></button>
                </div>

                <button type="submit" class="btn btn-primary w-100">Masuk <i class="bi bi-arrow-right ms-1"></i></button>
            </form>

            <p class="login-kaki">Program Studi Teknik Informatika<br>Sekolah Tinggi Teknologi Wastukancana Purwakarta</p>
        </section>
    </div>
</div>

<script src="../assets/app.js?v=<?= filemtime(__DIR__ . '/../assets/app.js') ?>"></script>
</body>
</html>
