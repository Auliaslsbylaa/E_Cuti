<?php
// =================================================================================
// BLOK PHP UNTUK GENERATE FORMULIR PEMBERIAN CUTI DARI TEMPLATE DOCX
// =================================================================================

// ---------------------------------------------------------------------------------
// START: KONFIGURASI DATABASE
// ---------------------------------------------------------------------------------
$servername = "localhost";
$username = "root";     
$password = "";         
$dbname = "db_cutikpu"; // PASTIKAN NAMA DATABASE CUTI ANDA
$tableName = "pengajuan_cuti";
$conn = @new mysqli($servername, $username, $password, $dbname); 

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// ==========================================================
// FUNGSI BANTU
// ==========================================================

// Fungsi untuk memetakan jenis cuti dari database ke placeholder template ({{cuti_ttahun}}, dll.)
function map_jenis_cuti($jenis) {
    $mapping = [
        'cuti tahunan' => ['cuti_ttahun' => 'X'],
        'cuti besar' => ['cuti_besar' => 'X'],
        'cuti sakit' => ['cuti_sakit' => 'X'],
        'cuti melahirkan' => ['cuti_lahir' => 'X'],
        'cuti karena alasan penting' => ['cuti_ap' => 'X'],
        'cuti di luar tanggungan negara' => ['cuti_negara' => 'X']
    ];
    
    $result = [
        'cuti_ttahun' => '', 'cuti_besar' => '', 'cuti_sakit' => '', 
        'cuti_lahir' => '', 'cuti_ap' => '', 'cuti_negara' => ''
    ];
    
    $jenis_lower = strtolower($jenis);
    
    if (isset($mapping[$jenis_lower])) {
        $result = array_merge($result, $mapping[$jenis_lower]);
    }
    return $result;
}

// ==========================================================
// 2. LOGIKA GENERASI FORMULIR CUTI
// ==========================================================
$id_cuti = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_cuti > 0) {
    $safe_id = $conn->real_escape_string($id_cuti);
    
    // --- QUERY DATA CUTI DAN DETAIL PEGAWAI ---
    // ASUMSI: pengajuan_cuti JOIN pegawai ON nip (SESUAIKAN NAMA TABEL DAN KOLOM ANDA)

    $sql = "SELECT * FROM `$tableName` WHERE `id_cuti` = '$safe_id'";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        $jenis_cuti_mapped = map_jenis_cuti($row['jenis_cuti']);

        // Data yang akan diisi ke template (PASTIKAN SEMUA KOMPONEN DIPISAHKAN KOMA)
        $data_to_fill = array_merge([
            // --- DATA PEGAWAI ---
            'nama' => htmlspecialchars($row['nip']),
            'nip' => htmlspecialchars($row['nip']),
            'jabatan' => htmlspecialchars($row['jabatan'] ?? 'N/A'),
            'masa_kerja' => htmlspecialchars($row['masa_kerja'] ?? 'N/A'),
            'unit_kerja' => htmlspecialchars($row['unit_kerja'] ?? 'N/A'), // <--- Baris ini harus diakhiri koma!
            
            // --- LAMANYA CUTI ---
            'lama_cuti' => htmlspecialchars($row['lama_cuti_hari']),
            'tanggal_mulai' => date('d F Y', strtotime($row['tanggal_mulai'])),
            'tanggal_akhir' => date('d F Y', strtotime($row['tanggal_selesai'])),
            
            // --- ALAMAT CUTI ---
            'alamat' => htmlspecialchars($row['alamat_cuti']),
            'telepon_cuti' => htmlspecialchars($row['telepon_cuti'] ?? $row['telepon_cuti_cuti']), 
            
            // --- KEPUTUSAN PEJABAT ---
            'disetujui' => (strtolower($row['status']) == 'disetujui') ? 'X' : '', 
            'dirubah' => '',
            'ditangguhkan' => (strtolower($row['status']) == 'ditangguhkan') ? 'X' : '',
            'ditolak' => (strtolower($row['status']) == 'ditolak') ? 'X' : '',
            
            // --- Tanda Tangan ---
            'tanggal_ttd' => date('d F Y'), 
            'jabatan+ttd' => 'Kepala Bagian SDM', 
            'nama_ttd' => 'Nama Pejabat TTD',
            'nip_ttd' => '190000000000000000'
            
        ], $jenis_cuti_mapped); 

        // --- Konfigurasi Path ---
        // ASUMSI: generate-cuti.php ada di public/pages/. Perlu naik dua level untuk ke root project.
        $storagePath = __DIR__ . '/../../storage/temp_docs/'; 
        $pythonExecutable = 'python'; 
        $pythonScriptPath = __DIR__ . '/../../python_scripts/generate_cuti.py'; 

        if (!is_dir($storagePath)) {
            mkdir($storagePath, 0777, true);
        }

        // --- Langkah 1: Tulis Data ke File JSON Sementara ---
        $jsonFileName = 'cuti_data_' . $id_cuti . '.json';
        $jsonFilePath = $storagePath . $jsonFileName;
        
        file_put_contents($jsonFilePath, json_encode($data_to_fill));

        // --- Langkah 2: Tentukan Path Output DOCX ---
        $outputFileName = 'Formulir_Cuti_' . $row['nip'] . '_' . time() . '.docx'; //harusnya nama pegawai 
        $outputPath = $storagePath . $outputFileName;

        // --- Langkah 3: Eksekusi Python ---
        $command = "$pythonExecutable " . escapeshellarg($pythonScriptPath) . " " . escapeshellarg($jsonFilePath) . " " . escapeshellarg($outputPath) . " 2>&1";
        $result = shell_exec($command);

        // --- Langkah 4: Bersihkan dan Unduh ---
        
        // Hapus file JSON sementara
        if (file_exists($jsonFilePath)) {
            unlink($jsonFilePath);
        }

        if (file_exists($outputPath) && filesize($outputPath) > 0) {
            // Unduh file
            header('Content-Description: File Transfer');
            header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
            header('Content-Disposition: attachment; filename="' . basename($outputFileName) . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($outputPath));
            readfile($outputPath);
            
            unlink($outputPath);
            exit;
        } else {
            // Gagal
            echo "Gagal menggenerate formulir cuti.";
            echo "<br>Error Python: <pre>" . htmlspecialchars($result) . "</pre>";
            exit;
        }

    } else {
        die("ID Cuti tidak valid atau data tidak ditemukan.");
    }
} else {
    die("ID Cuti harus disediakan.");
}

$conn->close();
?>