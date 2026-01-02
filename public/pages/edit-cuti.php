<?php
// =========================================================================
// edit-cuti.php - Diubah menjadi Fragment HTML (GET) & Endpoint AJAX (POST)
// =========================================================================

// ================== KONFIGURASI DATABASE & INISIALISASI ==================
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_cutikpu";
$conn = @new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    // Jika ada error koneksi, kirim JSON jika POST, atau HTML fragment jika GET
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Koneksi Database Gagal: ' . $conn->connect_error]);
        exit();
    }
    die('<div class="alert alert-danger mx-3 my-3">Koneksi Database Gagal: ' . htmlspecialchars($conn->connect_error) . '</div>');
}

// =================================================================
// LOGIKA POST (AJAX SUBMISSION) - Mengembalikan JSON
// =================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    header('Content-Type: application/json');
    
    // 1. Ambil dan Sanitasi Data
    $id_cuti = isset($_POST['id_cuti']) ? intval($_POST['id_cuti']) : 0;
    $jenis_cuti = $conn->real_escape_string($_POST['jenis_cuti'] ?? '');
    $tanggal_mulai = $conn->real_escape_string($_POST['tanggal_mulai'] ?? '');
    $tanggal_selesai = $conn->real_escape_string($_POST['tanggal_selesai'] ?? '');
    $lama_cuti_hari = isset($_POST['lama_cuti_hari']) ? intval($_POST['lama_cuti_hari']) : 0;
    $alasan_cuti = $conn->real_escape_string($_POST['alasan_cuti'] ?? '');
    $alamat_cuti = $conn->real_escape_string($_POST['alamat_cuti'] ?? '');
    
    // 2. Validasi Minimal
    if ($id_cuti <= 0 || empty($jenis_cuti) || empty($tanggal_mulai) || empty($tanggal_selesai) || empty($alasan_cuti) || empty($alamat_cuti) || $lama_cuti_hari <= 0) {
        echo json_encode(['success' => false, 'message' => 'Data tidak lengkap atau ID Cuti tidak valid.']);
        $conn->close();
        exit;
    }

    // 3. Query Update
    $sql = "UPDATE pengajuan_cuti SET jenis_cuti = ?, tanggal_mulai = ?, tanggal_selesai = ?, lama_cuti_hari = ?, alasan_cuti = ?, alamat_cuti = ? WHERE id_cuti = ? AND status = 'Menunggu'";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param('sssissi', $jenis_cuti, $tanggal_mulai, $tanggal_selesai, $lama_cuti_hari, $alasan_cuti, $alamat_cuti, $id_cuti);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                // Success
                echo json_encode(['success' => true, 'message' => 'Pengajuan cuti ID #' . $id_cuti . ' berhasil diperbarui.']);
            } else {
                // Not found, or status already processed
                echo json_encode(['success' => false, 'message' => 'Pengajuan cuti tidak ditemukan, sudah diproses, atau tidak ada perubahan data.']);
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
}

// =================================================================
// LOGIKA GET (LOAD FORM FRAGMENT) - Mengembalikan HTML
// =================================================================

// Ambil ID dari URL
$id_cuti = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id_cuti === 0) {
    echo '<div class="alert alert-danger mx-3 my-3">ID Pengajuan Cuti tidak valid.</div>';
    $conn->close();
    exit();
}

// 1. Query data untuk mengisi form
$sql = "
    SELECT 
        pc.id_cuti,
        pc.jenis_cuti,
        pc.tanggal_mulai,
        pc.tanggal_selesai,
        pc.lama_cuti_hari,
        pc.alasan_cuti,
        pc.alamat_cuti,
        pc.status,
        p.nama_pegawai,
        p.nip,
        p.jabatan
    FROM pengajuan_cuti pc
    JOIN pegawai p ON pc.nip = p.nip
    WHERE pc.id_cuti = ?
";

$cuti = null;
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $id_cuti);
    $stmt->execute();
    $result = $stmt->get_result();
    $cuti = $result->fetch_assoc();
    $stmt->close();
}

if (!$cuti) {
    echo '<div class="alert alert-danger mx-3 my-3">Data pengajuan cuti tidak ditemukan.</div>';
    $conn->close();
    exit();
}

// Hanya izinkan edit jika status 'Menunggu'
if ($cuti['status'] !== 'Menunggu') {
    echo '<div class="alert alert-warning mx-3 my-3">Pengajuan cuti ID #' . $id_cuti . ' tidak dapat diedit karena statusnya adalah **' . htmlspecialchars($cuti['status']) . '**.</div>';
    $conn->close();
    exit();
}

// Data untuk form
$nip = htmlspecialchars($cuti['nip']);
$nama_pegawai = htmlspecialchars($cuti['nama_pegawai']);
$jabatan = htmlspecialchars($cuti['jabatan']);
$jenis_cuti_selected = $cuti['jenis_cuti'];
$tanggal_mulai = $cuti['tanggal_mulai'];
$tanggal_selesai = $cuti['tanggal_selesai'];
$lama_cuti_hari = $cuti['lama_cuti_hari'];
$alamat_cuti = htmlspecialchars($cuti['alamat_cuti']);
$alasan_cuti = htmlspecialchars($cuti['alasan_cuti']);
?>

<style>
/* Style kustom untuk Material Dashboard (sesuaikan jika perlu) */
.form-section-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: #344767;
    margin-bottom: 15px;
    border-bottom: 2px solid #e9ecef;
    padding-bottom: 5px;
    display: flex;
    align-items: center;
}
.form-section-title span {
    margin-right: 5px;
    font-size: 1.3rem;
    color: #117a8b; 
}
.form-control[readonly] {
    background-color: #f8f9fa !important;
}
.textarea-fixed {
    resize: none;
    min-height: 100px;
}
/* Style untuk membuat form scrollable di modal (sesuai permintaan) */
.modal-form-scrollable {
    max-height: 70vh; 
    overflow-y: auto; 
    padding-right: 15px; /* Kompensasi scrollbar */
}
</style>

<div class="modal-form-scrollable">

    <form id="form-edit-cuti" method="POST" action="edit-cuti.php" class="p-4">
        <input type="hidden" name="id_cuti" value="<?php echo $id_cuti; ?>">
        
        <div class="mb-4">
            <div class="form-section-title">
                <span class="material-symbols-rounded">person</span> Data Pegawai
            </div>
            <div class="input-group input-group-static mb-3">
                <label>Nama Pegawai</label>
                <input type="text" class="form-control" value="<?php echo $nama_pegawai; ?>" readonly>
            </div>
            <div class="input-group input-group-static mb-3">
                <label>NIP</label>
                <input type="text" class="form-control" value="<?php echo $nip; ?>" readonly>
            </div>
            <div class="input-group input-group-static mb-3">
                <label>Jabatan</label>
                <input type="text" class="form-control" value="<?php echo $jabatan; ?>" readonly>
            </div>
        </div>

        <div class="mb-4">
            <div class="form-section-title">
                <span class="material-symbols-rounded">edit</span> Edit Detail Cuti
            </div>

            <div class="input-group input-group-static mb-4">
                <label for="jenis_cuti" class="ms-0">Jenis Cuti <span class="text-danger">*</span></label>
                <select class="form-control" id="jenis_cuti" name="jenis_cuti" required>
                    <option value="">Pilih Jenis Cuti</option>
                    <option value="Cuti Tahunan" <?php echo ($jenis_cuti_selected == 'Cuti Tahunan') ? 'selected' : ''; ?>>Cuti Tahunan</option>
                    <option value="Cuti Sakit" <?php echo ($jenis_cuti_selected == 'Cuti Sakit') ? 'selected' : ''; ?>>Cuti Sakit</option>
                    <option value="Cuti Besar" <?php echo ($jenis_cuti_selected == 'Cuti Besar') ? 'selected' : ''; ?>>Cuti Besar</option>
                    <option value="Cuti Melahirkan" <?php echo ($jenis_cuti_selected == 'Cuti Melahirkan') ? 'selected' : ''; ?>>Cuti Melahirkan</option>
                    <option value="Cuti Karena Alasan Penting" <?php echo ($jenis_cuti_selected == 'Cuti Karena Alasan Penting') ? 'selected' : ''; ?>>Cuti Karena Alasan Penting</option>
                </select>
            </div>
            <p id="error_jenis" class="text-danger text-sm ms-1" style="display:none;"></p>

            <div class="input-group input-group-static mb-4">
                <label>Tanggal Mulai <span class="text-danger">*</span></label>
                <input type="date" class="form-control" name="tanggal_mulai" id="tanggal_mulai" value="<?php echo $tanggal_mulai; ?>" required>
            </div>
            <p id="error_mulai" class="text-danger text-sm ms-1" style="display:none;"></p>

            <div class="input-group input-group-static mb-4">
                <label>Tanggal Selesai <span class="text-danger">*</span></label>
                <input type="date" class="form-control" name="tanggal_selesai" id="tanggal_selesai" value="<?php echo $tanggal_selesai; ?>" required>
            </div>
            <p id="error_selesai" class="text-danger text-sm ms-1" style="display:none;"></p>

            <div class="input-group input-group-static mb-4">
                <label>Lama Cuti (Hari) <span class="text-danger">*</span></label>
                <input type="number" class="form-control" name="lama_cuti_hari" id="lama_cuti_hari" value="<?php echo $lama_cuti_hari; ?>" readonly required>
            </div>
            <p id="error_lama" class="text-danger text-sm ms-1" style="display:none;"></p>

            <div class="input-group input-group-static mb-4">
                <label>Alamat Selama Cuti (Minimal 5 karakter) <span class="text-danger">*</span></label>
                <textarea class="form-control textarea-fixed" rows="3" name="alamat_cuti" id="alamat_cuti" required><?php echo $alamat_cuti; ?></textarea>
            </div>
            <p id="error_alamat" class="text-danger text-sm ms-1" style="display:none;"></p>

            <div class="input-group input-group-static mb-4">
                <label>Alasan Cuti (Minimal 10 karakter) <span class="text-danger">*</span></label>
                <textarea class="form-control textarea-fixed" rows="4" name="alasan_cuti" id="alasan_cuti" required><?php echo $alasan_cuti; ?></textarea>
            </div>
            <p id="error_alasan" class="text-danger text-sm ms-1" style="display:none;"></p>
        </div>
    </form>
</div>
<script>
    // =================================================================
    // CLIENT-SIDE VALIDATION & LOGIC (Hanya berjalan saat form dimuat)
    // =================================================================
    const formEdit = document.getElementById('form-edit-cuti');
    const tanggalMulaiInput = document.getElementById('tanggal_mulai');
    const tanggalSelesaiInput = document.getElementById('tanggal_selesai');
    const lamaCutiHariInput = document.getElementById('lama_cuti_hari');
    const jenisCutiInput = document.getElementById('jenis_cuti');
    const alamatCutiInput = document.getElementById('alamat_cuti');
    const alasanCutiInput = document.getElementById('alasan_cuti');

    function displayError(id, message) {
        const el = document.getElementById(id);
        el.textContent = message;
        el.style.display = 'block';
    }
    
    function hideAllErrors() {
        document.getElementById('error_jenis').style.display = 'none';
        document.getElementById('error_mulai').style.display = 'none';
        document.getElementById('error_selesai').style.display = 'none';
        document.getElementById('error_lama').style.display = 'none';
        document.getElementById('error_alamat').style.display = 'none';
        document.getElementById('error_alasan').style.display = 'none';
    }

    function calculateDays() {
        const mulai = tanggalMulaiInput.value;
        const selesai = tanggalSelesaiInput.value;
        
        if (mulai && selesai) {
            const dateMulai = new Date(mulai);
            const dateSelesai = new Date(selesai);

            // Cek apakah tanggal valid dan mulai <= selesai
            if (dateMulai > dateSelesai) {
                lamaCutiHariInput.value = 0;
                return;
            }

            // Hitung selisih hari (termasuk hari terakhir)
            const timeDiff = dateSelesai.getTime() - dateMulai.getTime();
            const dayDiff = Math.ceil(timeDiff / (1000 * 3600 * 24)) + 1; // +1 untuk hari terakhir
            
            lamaCutiHariInput.value = dayDiff > 0 ? dayDiff : 0;
        } else {
            lamaCutiHariInput.value = 0;
        }
    }

    // Pasang listeners untuk perhitungan hari
    tanggalMulaiInput.addEventListener('change', calculateDays);
    tanggalSelesaiInput.addEventListener('change', calculateDays);

    // Override form submission default
    formEdit.onsubmit = function(e) {
        e.preventDefault(); 
        
        hideAllErrors();
        
        let isValid = true;
        
        const jenisCuti = jenisCutiInput.value;
        const tanggalMulai = tanggalMulaiInput.value;
        const tanggalSelesai = tanggalSelesaiInput.value;
        const lamaCutiHari = parseInt(lamaCutiHariInput.value);
        const alamatCuti = alamatCutiInput.value.trim();
        const alasanCuti = alasanCutiInput.value.trim();

        // 1. Validasi Jenis Cuti
        if (!jenisCuti) {
            displayError('error_jenis', 'Jenis cuti wajib dipilih.');
            isValid = false;
        }

        // 2. Validasi Tanggal Mulai & Selesai
        if (!tanggalMulai) {
            displayError('error_mulai', 'Tanggal mulai cuti wajib diisi.');
            isValid = false;
        }
        if (!tanggalSelesai) {
            displayError('error_selesai', 'Tanggal selesai cuti wajib diisi.');
            isValid = false;
        }

        // 3. Validasi Perbandingan Tanggal & Lama Cuti
        if (tanggalMulai && tanggalSelesai) {
            const dateMulai = new Date(tanggalMulai);
            const dateSelesai = new Date(tanggalSelesai);

            if (dateMulai > dateSelesai) {
                displayError('error_selesai', 'Tanggal selesai tidak boleh sebelum tanggal mulai.');
                isValid = false;
            }
        }
        if (lamaCutiHari <= 0) {
            displayError('error_lama', 'Lama cuti harus lebih dari 0 hari. Periksa tanggal mulai dan selesai.');
            isValid = false;
        }

        // 4. Validasi Alamat Selama Cuti
        if (alamatCuti.length < 5) {
            displayError('error_alamat', 'Alamat selama cuti wajib diisi minimal 5 karakter.');
            isValid = false;
        }
        
        // 5. Validasi Alasan Cuti
        if (alasanCuti.length < 10) {
            displayError('error_alasan', 'Alasan cuti wajib diisi minimal 10 karakter.');
            isValid = false;
        }

        // Jika semua validasi sukses, izinkan submission AJAX (ini akan didengar oleh riwayat-cuti.php)
        if (isValid) {
            // Karena ini adalah fragment di dalam modal, kita biarkan event submit berjalan
            // yang akan ditangkap oleh handleEditSubmit di riwayat-cuti.php
            return true;
        }
        
        return false; 
    }

</script>
<?php $conn->close(); ?>