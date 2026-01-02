<?php
// FILE: set-cuti-session.php

// Mulai session
session_start();

// Ambil ID dan Aksi (edit/process) dari URL GET
$id_cuti = $_GET['id'] ?? null;
$action = $_GET['action'] ?? null; 

// Tentukan halaman tujuan default jika input tidak valid
$redirect_page = 'riwayat-cuti.php';

if ($id_cuti) {
    
    // Simpan ID yang akan diproses ke Session
    $_SESSION['cuti_id_to_process'] = $id_cuti;
    
    // Tentukan halaman tujuan berdasarkan 'action'
    if ($action == 'edit') {
        $redirect_page = 'edit-cuti.php';
    } elseif ($action == 'process') {
        $redirect_page = 'proses-cuti.php'; // Ganti dengan nama file proses cuti Anda
    }
}

// Redirect ke halaman tujuan
header("Location: " . $redirect_page);
exit();
?>