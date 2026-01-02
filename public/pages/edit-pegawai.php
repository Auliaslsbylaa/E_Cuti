<?php
// =================================================================================
// BLOK PHP UNTUK KONEKSI DATABASE DAN PENGAMBILAN DATA PEGAWAI
// =================================================================================

// ---------------------------------------------------------------------------------
// START: KONFIGURASI DATABASE
// ---------------------------------------------------------------------------------
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_cutikpu"; // PASTIKAN NAMA DATABASE INI SUDAH ADA
// ---------------------------------------------------------------------------------

$db_error = false;
$db_error_message = '';
$nip = $_GET['nip'] ?? ''; // Ambil NIP dari URL
$pegawai_data = null;

// opsi jabatan
$daftar_jabatan = [
    "Analis Data",
    "Staf Administrasi",
    "Kepala Bagian",
    "Kepala Divisi",
    "Sekretaris"
];

// Inisialisasi koneksi
$conn = @new mysqli($servername, $username, $password, $dbname);

// Periksa koneksi
if ($conn->connect_error) {
    $db_error = true;
    $db_error_message = "Koneksi Gagal: Pastikan server MySQL berjalan. Error: " . $conn->connect_error;
}

if (!$db_error && !empty($nip)) {
    // 1. Ambil Data Pegawai berdasarkan NIP
    // Catatan: Kolom Tanggal Masuk/Masa Kerja tidak diambil sesuai permintaan user untuk dihilangkan dari form edit.
    $sql = "SELECT nip, nama_pegawai, jabatan, unit_kerja, telepon, alamat FROM pegawai WHERE nip = ?";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param('s', $nip);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $pegawai_data = $result->fetch_assoc();
            
            // Assign variables for form
            $nama_pegawai = $pegawai_data['nama_pegawai'];
            $jabatan = $pegawai_data['jabatan'];
            $unit_kerja = $pegawai_data['unit_kerja'];
            $telepon = $pegawai_data['telepon'];
            $alamat = $pegawai_data['alamat'];
            
        } else {
            $db_error = true;
            $db_error_message = "Pegawai dengan NIP '{$nip}' tidak ditemukan.";
        }
        $stmt->close();
    } else {
        $db_error = true;
        $db_error_message = "Prepared Statement Gagal: " . $conn->error;
    }
} else if (empty($nip)) {
    // Jika tidak ada NIP
    $db_error = true;
    $db_error_message = "Parameter NIP tidak ditemukan. Tidak dapat memuat halaman edit.";
}


// Tutup koneksi di akhir skrip
register_shutdown_function(function() use (&$conn) {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
});

// Fallback jika data gagal diambil (untuk mencegah error pada HTML di bawah)
if ($pegawai_data === null) {
    $nama_pegawai = '';
    $jabatan = '';
    $unit_kerja = '';
    $telepon = '';
    $alamat = '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>CutiKPU | Edit Pegawai</title> 
  
  <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,900" />
  <link href="../assets/css/nucleo-icons.css" rel="stylesheet" />
  <link href="../assets/css/nucleo-svg.css" rel="stylesheet" />
  <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
  <link id="pagestyle" href="../assets/css/material-dashboard.css?v=3.2.0" rel="stylesheet" />

  <style>
    /* Custom style untuk konsistensi dengan data-pegawai.php */
    :root{ --kpu-red:#C70000; }
    .bg-gradient-kpu {
        background-color: var(--kpu-red) !important;
        background-image: linear-gradient(195deg, var(--kpu-red) 0%, #a80000 100%) !important;
    }
    .input-group-outline select {
        padding: 0.5rem 0.75rem !important;
    }
  </style>
</head>

<body class="g-sidenav-show bg-gray-100">
  <main class="main-content position-relative h-100 border-radius-lg pt-4">
    <div class="container-fluid py-4">
      
      <div class="row">
        <div class="col-lg-8 col-md-10 col-12 mx-auto">
          <div class="card my-4">
            <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
              <div class="bg-gradient-kpu shadow-primary border-radius-lg pt-4 pb-3 d-flex align-items-center px-4">
                <a href="data-pegawai.php" class="text-white me-3 opacity-8"><i class="fas fa-arrow-left fa-lg"></i></a>
                <h6 class="text-white text-capitalize mb-0">Edit Data Pegawai</h6>
              </div>
            </div>
            
            <div class="card-body px-4 pb-2">
                
              <?php if ($db_error): ?>
                <div class="alert alert-danger alert-dismissible text-white mt-3" role="alert">
                  <span class="text-sm"><strong>Kesalahan:</strong> <?php echo htmlspecialchars($db_error_message); ?></span>
                </div>
              <?php elseif ($pegawai_data): ?>
              
                <form action="update-pegawai.php" method="POST">
                  <input type="hidden" name="nip_lama" value="<?= htmlspecialchars($nip) ?>">

                  <h6 class="text-uppercase text-body text-xs font-weight-bolder mt-4 mb-3">Informasi Utama</h6>
                  
                  <div class="row">
                    <div class="col-md-12">
                      <div class="input-group input-group-outline is-filled my-3">
                        <label class="form-label">NIP (Tidak dapat diubah)</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($nip) ?>" disabled readonly>
                      </div>
                    </div>
                  </div>
                  
                  <div class="row">
                    <div class="col-md-12">
                      <div class="input-group input-group-outline is-filled my-3">
                        <label class="form-label">Nama Pegawai</label>
                        <input type="text" name="nama_pegawai" class="form-control" value="<?= htmlspecialchars($nama_pegawai) ?>" required>
                      </div>
                    </div>
                  </div>

                  <h6 class="text-uppercase text-body text-xs font-weight-bolder mt-4 mb-3">Detail Kepegawaian</h6>
                  
                  <div class="row">
                    <div class="col-md-6">
                      <div class="input-group input-group-outline is-filled my-3">
                        <label class="form-label">Jabatan</label>
                        <select name="jabatan" class="form-control" required>
                          <?php foreach ($daftar_jabatan as $j): ?>
                            <option value="<?= htmlspecialchars($j) ?>" <?= $jabatan == $j ? "selected" : "" ?>><?= htmlspecialchars($j) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                    </div>
                    
                    <div class="col-md-6">
                      <div class="input-group input-group-outline is-filled my-3">
                        <label class="form-label">Unit Kerja</label>
                        <input type="text" name="unit_kerja" class="form-control" value="<?= htmlspecialchars($unit_kerja) ?>" required>
                      </div>
                    </div>
                  </div>
                  
                  <h6 class="text-uppercase text-body text-xs font-weight-bolder mt-4 mb-3">Informasi Kontak</h6>

                  <div class="row">
                    <div class="col-md-6">
                      <div class="input-group input-group-outline is-filled my-3">
                        <label class="form-label">Nomor Telepon</label>
                        <input type="text" name="telepon" class="form-control" value="<?= htmlspecialchars($telepon) ?>">
                      </div>
                    </div>
                    
                    <div class="col-md-6">
                       <div class="input-group input-group-outline is-filled my-3">
                        <label class="form-label">Alamat</label>
                        <input type="text" name="alamat" class="form-control" value="<?= htmlspecialchars($alamat) ?>">
                      </div>
                    </div>
                  </div>

                  <div class="d-flex justify-content-end mt-4 pt-2 border-top">
                    <button type="submit" class="btn bg-gradient-kpu me-2">
                      <i class="material-symbols-rounded text-sm me-1">save</i> Simpan Perubahan
                    </button>
                    <a href="data-pegawai.php" class="btn btn-outline-secondary">Batal</a>
                  </div>
                  
                </form>
                
              <?php else: ?>
                <p class="text-center text-danger py-4">Gagal memuat data pegawai.</p>
              <?php endif; ?>
              
            </div>
          </div>
        </div>
      </div>
      
    </div>
  </main>

  <script src="../assets/js/core/popper.min.js"></script>
  <script src="../assets/js/core/bootstrap.min.js"></script>
  <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
  <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
  <script>
    var win = navigator.platform.indexOf('Win') > -1;
    if (win && document.querySelector('#sidenav-scrollbar')) {
      var options = {
        damping: '0.5'
      }
      Scrollbar.init(document.querySelector('#sidenav-scrollbar'), options);
    }
  </script>
  <script src="../assets/js/material-dashboard.min.js?v=3.2.0"></script>
</body>

</html>