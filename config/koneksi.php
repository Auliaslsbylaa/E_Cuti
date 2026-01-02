<?php
$host = "localhost";
$user = "root";        // ubah jika bukan root
$pass = "";            // ubah jika password MySQL Anda tidak kosong
$db   = "db_cutikpu";    // pastikan nama database benar

$conn = new mysqli($host, $user, $pass, $db);

// Cek apakah koneksi gagal
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}
?>
