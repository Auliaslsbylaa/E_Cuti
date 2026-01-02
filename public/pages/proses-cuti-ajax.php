<?php
// proses-cuti-ajax.php (PERBAIKAN KRITIS)

// Set header Content-Type agar browser tahu ini JSON (Harus di awal)
header('Content-Type: application/json');

// Cek metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Jika diakses langsung via GET
    echo json_encode(['success' => false, 'message' => 'Metode permintaan tidak diizinkan.']);
    exit;
}

// ================== KONFIGURASI DATABASE ==================
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_cutikpu";
$conn = @new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Koneksi Database Gagal: ' . $conn->connect_error]);
    exit;
}

// ================== LOGIKA PROSES ==================

// 1. Ambil dan Sanitasi Data
// Catatan: Pastikan nama field POST yang dikirim oleh form AJAX adalah 'catatan_pejabat'
$id_cuti = isset($_POST['id_cuti']) ? intval($_POST['id_cuti']) : 0;
$status_keputusan = $conn->real_escape_string($_POST['status_keputusan'] ?? '');
// Pastikan nama variabel POST yang diambil dari form
$catatan_pejabat = $conn->real_escape_string($_POST['catatan_pejabat'] ?? ''); 

// 2. Validasi Minimal Sisi Server
if ($id_cuti <= 0 || empty($status_keputusan)) {
    echo json_encode(['success' => false, 'message' => 'ID Cuti atau Status Keputusan tidak boleh kosong.']);
    $conn->close();
    exit;
}

$allowed_statuses = ['Disetujui', 'Ditolak', 'Ditangguhkan'];
if (!in_array($status_keputusan, $allowed_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Status keputusan tidak valid.']);
    $conn->close();
    exit;
}

// Logika validasi catatan: Wajib jika Ditolak/Ditangguhkan
if (($status_keputusan == 'Ditolak' || $status_keputusan == 'Ditangguhkan') && empty($catatan_pejabat)) {
    echo json_encode(['success' => false, 'message' => 'Catatan wajib diisi jika keputusan Ditolak atau Ditangguhkan.']);
    $conn->close();
    exit;
}

// 3. Query Update (Hanya jika status 'Menunggu')
// Catatan: Menggunakan 'catatan_pejabat' sebagai kolom database (sesuai kode Anda)
$sql = "UPDATE pengajuan_cuti SET status = ?, catatan_pejabat = ?, tanggal_persetujuan = NOW() WHERE id_cuti = ? AND status = 'Menunggu'";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param('ssi', $status_keputusan, $catatan_pejabat, $id_cuti);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            // Success
            echo json_encode(['success' => true, 'message' => 'Keputusan cuti ID #' . $id_cuti . ' berhasil disimpan. Status: ' . $status_keputusan]);
        } else {
            // Not found, or status already processed (status != 'Menunggu')
            echo json_encode(['success' => false, 'message' => 'Pengajuan cuti tidak ditemukan, atau statusnya sudah diproses sebelumnya. (ID: ' . $id_cuti . ')']);
        }
    } else {
        // Execution error
        echo json_encode(['success' => false, 'message' => 'Gagal eksekusi update: ' . $stmt->error]);
    }
    $stmt->close();
} else {
    // Prepare error
    echo json_encode(['success' => false, 'message' => 'Gagal mempersiapkan statement: ' . $conn->error]);
}

$conn->close();
exit;

/*
    HAPUS BLOK KODE REDUNDAN DI BAWAH INI KARENA MENYEBABKAN ERROR
    ------------------------------------------------------------------
    
    header('Content-Type: application/json'); // TIDAK DIPERLUKAN LAGI
    
    $response = [
        'success' => true, 
        'message' => "Keputusan cuti ID #12 berhasil disimpan."
    ];
    echo json_encode($response);
    exit;
*/
?>