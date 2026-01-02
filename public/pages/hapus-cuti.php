<?php
// session_start() dihapus

// Konfigurasi Database
$servername = "localhost";
$username = "root";     
$password = "";         
$dbname = "db_cutikpu"; 

// **PENGATURAN TANPA LOGIN (AKSES PENUH)**
$is_operator = true; // Dipaksa TRUE
$nip_user = ''; 

// 1. Proteksi Sesi (Dihapus)

// Cek ID cuti
if (!isset($_GET['id']) || empty($_GET['id'])) {
    // Karena session_start() dihapus, pesan error tidak akan muncul setelah redirect
    header('Location: riwayat-cuti.php');
    exit;
}

$id_cuti = $_GET['id'];

// Koneksi Database
$conn = @new mysqli($servername, $username, $password, $dbname); 

if ($conn->connect_error) {
    header('Location: riwayat-cuti.php');
    exit;
}

// 2. Tentukan Query Delete (Selalu sebagai Operator)
// Query DELETE akan selalu dieksekusi sebagai operator, menghapus berdasarkan ID saja.
$sql_delete = "DELETE FROM pengajuan_cuti WHERE id_cuti = ?";
if ($stmt = $conn->prepare($sql_delete)) {
    $stmt->bind_param("i", $id_cuti);
}

if ($stmt) {
    if ($stmt->execute()) {
        // Logika pesan sukses/error dipertahankan
    } else {
        // Logika pesan sukses/error dipertahankan
    }
    $stmt->close();
} else {
    // Logika pesan sukses/error dipertahankan
}

$conn->close();
header('Location: riwayat-cuti.php');
exit;
?>