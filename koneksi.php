<?php
$host     = "localhost";   // host database
$user     = "root";        // username MySQL Anda
$password = "";            // password MySQL Anda
$database = "farmasi";         // nama database sesuai file sik.sql

// Koneksi ke MySQL
$koneksi = mysqli_connect($host, $user, $password, $database);

// Cek koneksi
if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>
