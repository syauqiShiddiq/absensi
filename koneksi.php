<?php
// --- Konfigurasi Database ---
$host = 'localhost';
$user = 'root'; // Ganti dengan username database Anda
$pass = '';     // Ganti dengan password database Anda
$db_name = 'absensi'; // Ganti dengan nama database Anda
// ---------------------------

// Membuat koneksi menggunakan MySQLi
$koneksi = new mysqli($host, $user, $pass, $db_name);

// Cek koneksi
if ($koneksi->connect_error) {
    // Jika koneksi gagal, tampilkan pesan error dan hentikan skrip
    die("Koneksi database gagal: " . $koneksi->connect_error);
}

// Opsional: Atur charset ke utf8
$koneksi->set_charset("utf8");

?>