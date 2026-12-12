<?php
/** Pintu masuk aplikasi: arahkan ke halaman login atau halaman utama. */
require_once __DIR__ . '/config/koneksi.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: pages/dashboard.php');
} else {
    header('Location: auth/login.php');
}
exit;
