<?php
// Tiga baris ini untuk memaksa PHP menampilkan error di layar
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$host = "sql213.infinityfree.com";
$user = "if0_42987164";
$pass = "Qs3Cwu8SaF84Fl";
$db = "if0_42987164_lost_and_found";
$port = "3306";

$conn = mysqli_connect($host, $user, $pass, $db, $port);

if (!$conn) {
    die("Koneksi ke database gagal: " . mysqli_connect_error());
}

date_default_timezone_set('Asia/Jakarta');
mysqli_query($conn, "SET time_zone = '+07:00'");
session_start();
?>