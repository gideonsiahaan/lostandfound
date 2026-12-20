<?php
include 'koneksi.php';
if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] === 'admin') {
    header("Location: admin_verifikasi.php");
    exit;
}

// Semua pengguna non-admin berperan sebagai mahasiswa
$_SESSION['role'] = 'mahasiswa';
header("Location: cari_barang.php");
exit;
?>
