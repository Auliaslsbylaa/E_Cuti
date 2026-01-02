<?php
// FILE: C:\Users\user\ecutikpu\public\pages\update-pegawai.php

// Pastikan koneksi.php sudah ter-include
require_once("../../config/koneksi.php"); 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Ambil dan bersihkan data dari POST
    $id_pegawai   = $_POST['id_pegawai'] ?? null;
    $nip          = $_POST['nip'] ?? '';
    $nama_pegawai = $_POST['nama_pegawai'] ?? '';
    $jabatan      = $_POST['jabatan'] ?? '';
    $email        = $_POST['email'] ?? '';
    $password     = $_POST['password'] ?? '';
    
    // Validasi ID Pegawai
    if (empty($id_pegawai)) {
        die("Error: ID Pegawai untuk update tidak ditemukan.");
    }
    
    // 2. Tentukan Query (dengan atau tanpa update password)
    
    if (!empty($password)) {
        // Jika password diisi, enkripsi dan sertakan dalam UPDATE
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $sql = "UPDATE pegawai SET nip=?, nama_pegawai=?, jabatan=?, email=?, password=? WHERE id_pegawai=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssi", $nip, $nama_pegawai, $jabatan, $email, $hashed_password, $id_pegawai);
        
    } else {
        // Jika password dikosongkan, hanya update data lainnya
        $sql = "UPDATE pegawai SET nip=?, nama_pegawai=?, jabatan=?, email=? WHERE id_pegawai=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $nip, $nama_pegawai, $jabatan, $email, $id_pegawai);
    }
    
    // 3. Eksekusi Query
    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        
        // Alihkan kembali ke halaman daftar pegawai dengan pesan sukses
        header("Location: pegawai.php?success=edit");
        exit();
        
    } else {
        // Jika gagal
        $error_message = urlencode("Gagal memperbarui data: " . $stmt->error);
        $stmt->close();
        $conn->close();
        
        // Alihkan kembali ke halaman edit dengan pesan error
        header("Location: edit-pegawai.php?nip={$nip}&error={$error_message}");
        exit();
    }

} else {
    // Jika diakses tanpa metode POST
    header("Location: pegawai.php");
    exit();
}
?>