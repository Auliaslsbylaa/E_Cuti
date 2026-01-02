<?php
// =========================================================================
// proses-cuti.php - FRAGMENT AJAX (GET Logic ONLY)
// Menampilkan form proses keputusan cuti ke dalam Modal
// =========================================================================

// ================== KONFIGURASI DATABASE ==================
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_cutikpu";
$conn = @new mysqli($servername, $username, $password, $dbname);

$id_cuti = isset($_REQUEST['id']) ? intval($_REQUEST['id']) : 0;

if ($id_cuti === 0) {
    die('<div class="alert alert-danger mx-3 my-3">ID Pengajuan Cuti tidak valid.</div>');
}

if ($conn->connect_error) {
    die('<div class="alert alert-danger mx-3 my-3">Koneksi Database Gagal: ' . htmlspecialchars($conn->connect_error) . '</div>');
}

// ================== FUNGSI UTILITY ==================
if (!function_exists('format_tgl_indo')) {
    function format_tgl_indo($tanggal) {
        if (!$tanggal || $tanggal == '0000-00-00') return '-';
        $nama_bulan = array(1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des');
        $tahun = substr($tanggal, 0, 4);
        $bulan = (int)substr($tanggal, 5, 2);
        $tgl = substr($tanggal, 8, 2);
        return $tgl . " " . $nama_bulan[$bulan] . " " . $tahun;
    }
}

// ----------------------------------------------------------------
// LOGIKA GET (MENAMPILKAN FORM FRAGMENT)
// ----------------------------------------------------------------

// Query data cuti
$sql = "
    SELECT 
        pc.id_cuti, pc.jenis_cuti, pc.tanggal_mulai, pc.tanggal_selesai, pc.lama_cuti_hari, pc.alasan_cuti,
        pc.status, p.nama_pegawai, p.nip, p.jabatan, pc.catatan_pejabat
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
$conn->close();

if (!$cuti) {
    die('<div class="alert alert-danger mx-3 my-3">Data pengajuan cuti tidak ditemukan.</div>');
}

// Hanya tampilkan form jika statusnya 'Menunggu'
if ($cuti['status'] !== 'Menunggu') {
    die('<div class="alert alert-warning mx-3 my-3">Pengajuan cuti ID #' . $id_cuti . ' tidak dapat diproses karena statusnya adalah **' . htmlspecialchars($cuti['status']) . '**.</div>');
}

// Data yang sudah ada
$nip = htmlspecialchars($cuti['nip']);
$nama_pegawai = htmlspecialchars($cuti['nama_pegawai']);
$jabatan = htmlspecialchars($cuti['jabatan']);
$jenis_cuti = htmlspecialchars($cuti['jenis_cuti']);
$tanggal_mulai = format_tgl_indo($cuti['tanggal_mulai']);
$tanggal_selesai = format_tgl_indo($cuti['tanggal_selesai']);
$lama_cuti_hari = $cuti['lama_cuti_hari'];
$catatan_pejabat_lama = htmlspecialchars($cuti['catatan_pejabat'] ?? ''); // Catatan sebelumnya (jika ada)
$alasan_cuti = htmlspecialchars($cuti['alasan_cuti']);
?>

<style>
.form-section-title {
    font-size: 1.1rem; font-weight: 700; color: #344767; margin-bottom: 15px;
    border-bottom: 2px solid #e9ecef; padding-bottom: 5px; display: flex;
    align-items: center;
}
.modal-form-scrollable { max-height: 70vh; overflow-y: auto; padding-right: 15px; }
.cuti-info-box { background-color: #f8f9fa; border: 1px solid #e9ecef; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
.cuti-info-box strong { color: #344767; }
</style>

<div class="modal-form-scrollable">

    <form id="form-proses-cuti" method="POST" action="proses-cuti-ajax.php" class="p-4">
        <input type="hidden" name="id_cuti" value="<?php echo $id_cuti; ?>">
        
        <div class="cuti-info-box">
            <h6 class="text-primary mb-3">Ringkasan Pengajuan Cuti</h6>
            <p class="text-sm mb-1"><strong>Pegawai:</strong> <?php echo $nama_pegawai; ?> (NIP: <?php echo $nip; ?>)</p>
            <p class="text-sm mb-1"><strong>Jabatan:</strong> <?php echo $jabatan; ?></p>
            <p class="text-sm mb-1"><strong>Jenis Cuti:</strong> <?php echo $jenis_cuti; ?></p>
            <p class="text-sm mb-1"><strong>Periode:</strong> <?php echo $tanggal_mulai; ?> s/d <?php echo $tanggal_selesai; ?> (<?php echo $lama_cuti_hari; ?> Hari)</p>
            <p class="text-sm mb-0"><strong>Alasan:</strong> <?php echo $alasan_cuti; ?></p>
        </div>

        <div class="mb-4">
            <div class="form-section-title">
                <span class="material-symbols-rounded">gavel</span> Keputusan Persetujuan
            </div>

            <div class="input-group input-group-static mb-4">
                <label for="status_keputusan" class="ms-0">Status Keputusan <span class="text-danger">*</span></label>
                <select class="form-control" id="status_keputusan" name="status_keputusan" required>
                    <option value="">Pilih Keputusan</option>
                    <option value="Disetujui">Disetujui</option>
                    <option value="Ditolak">Ditolak</option>
                    <option value="Ditangguhkan">Ditangguhkan</option>
                </select>
            </div>
            <p id="error_status" class="text-danger text-sm ms-1" style="display:none;"></p>

            <div class="input-group input-group-static mb-4">
                <label>Catatan/Alasan Keputusan (Wajib diisi jika Ditolak/Ditangguhkan) <span class="text-danger">*</span></label>
                <textarea class="form-control" rows="4" name="catatan_pejabat" id="catatan_pejabat" required><?php echo $catatan_pejabat_lama; ?></textarea>
            </div>
            <p id="error_catatan" class="text-danger text-sm ms-1" style="display:none;"></p>
        </div>
    </form>
</div>

<script>
    // =================================================================
    // CLIENT-SIDE VALIDATION & LOGIC
    // =================================================================
    const formProses = document.getElementById('form-proses-cuti');
    const statusKeputusanInput = document.getElementById('status_keputusan');
    const catatanPejabatInput = document.getElementById('catatan_pejabat');
    const errorCatatan = document.getElementById('error_catatan');
    const errorStatus = document.getElementById('error_status');

    function displayError(el, message) {
        el.textContent = message;
        el.style.display = 'block';
    }
    
    function hideAllErrors() {
        errorCatatan.style.display = 'none';
        errorStatus.style.display = 'none';
    }

    // Listener untuk mengaktifkan atau menonaktifkan validasi catatan
    statusKeputusanInput.addEventListener('change', function() {
        const status = this.value;
        const catatanLabel = formProses.querySelector('label[for="catatan_pejabat"]');
        
        if (status === 'Ditolak' || status === 'Ditangguhkan') {
            catatanPejabatInput.required = true;
            catatanLabel.innerHTML = 'Catatan/Alasan Keputusan (Wajib diisi) <span class="text-danger">*</span>';
        } else {
            // Jika Disetujui, catatan boleh kosong, tapi kita tetap wajibkan agar ada minimal pengisian (praktik terbaik)
            catatanPejabatInput.required = true; 
            catatanLabel.innerHTML = 'Catatan/Alasan Keputusan (Isi untuk konfirmasi) <span class="text-danger">*</span>';
        }
    });
    
    // Panggil sekali saat dimuat untuk menyesuaikan label
    statusKeputusanInput.dispatchEvent(new Event('change'));

    // Override form submission default
    formProses.onsubmit = function(e) {
        e.preventDefault(); 
        hideAllErrors();
        
        let isValid = true;
        const status = statusKeputusanInput.value;
        const catatan = catatanPejabatInput.value.trim();

        // 1. Validasi Status
        if (!status) {
            displayError(errorStatus, 'Status keputusan wajib dipilih.');
            isValid = false;
        }

        // 2. Validasi Catatan
        if (catatan.length < 5) {
            displayError(errorCatatan, 'Catatan harus diisi minimal 5 karakter sebagai konfirmasi keputusan.');
            isValid = false;
        }

        // Jika semua validasi sukses, picu custom event yang akan ditangkap di riwayat-cuti.php
        if (isValid) {
            // Kita menggunakan custom event 'validProcessSubmit' karena tombol submit ada di modal footer
            formProses.dispatchEvent(new Event('validProcessSubmit', { bubbles: true }));
        }
        
        return false; 
    }
</script>