<?php
// proses-cuti-ajax.php
header('Content-Type: application/json');

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_cutikpu";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Koneksi database gagal']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_cuti = $_POST['id_cuti'];
    $status_baru = $_POST['status'];
    $catatan = $_POST['catatan'] ?? '';

    // 1. Ambil data pengajuan sebelum update
    $sql_get = "SELECT nip, jenis_cuti, lama_cuti_hari, status FROM pengajuan_cuti WHERE id_cuti = ?";
    $stmt_get = $conn->prepare($sql_get);
    $stmt_get->bind_param("i", $id_cuti);
    $stmt_get->execute();
    $data_cuti = $stmt_get->get_result()->fetch_assoc();

    if (!$data_cuti) {
        echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
        exit;
    }

    $conn->begin_transaction();

    try {
        // 2. Update status pengajuan
        $sql_update = "UPDATE pengajuan_cuti SET status = ?, keterangan = ? WHERE id_cuti = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("ssi", $status_baru, $catatan, $id_cuti);
        $stmt_update->execute();

        // 3. Potong Saldo jika status berubah jadi 'Disetujui'
        if ($status_baru === 'Disetujui' && $data_cuti['status'] !== 'Disetujui') {
            if ($data_cuti['jenis_cuti'] === 'Cuti Tahunan') {
                // Asumsi kolom sisa_2026 di tabel sisa_cuti sesuai tahun berjalan
                $sql_potong = "UPDATE sisa_cuti SET sisa_2026 = sisa_2026 - ? WHERE nip = ?";
                $stmt_potong = $conn->prepare($sql_potong);
                $stmt_potong->bind_param("is", $data_cuti['lama_cuti_hari'], $data_cuti['nip']);
                $stmt_potong->execute();
            }
        }

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Status diperbarui dan saldo telah dipotong.']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Gagal: ' . $e->getMessage()]);
    }
}
?>