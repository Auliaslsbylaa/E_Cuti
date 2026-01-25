<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_cutikpu";

$conn = @new mysqli($servername, $username, $password, $dbname); 

$submission_status = '';
$db_error_message = '';

if ($conn->connect_error) {
    $submission_status = 'db_error';
    $db_error_message = $conn->connect_error;
}

// --- TAMBAHKAN INI: DEFINISI VARIABEL TAHUN ---
$current_year = date('Y');
$prev_year_1  = $current_year - 1;
$prev_year_2  = $current_year - 2;

// 1. AMBIL DATA PEGAWAI DARI DATABASE
$pegawai_data = [];
$res = $conn->query("SELECT * FROM pegawai");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $pegawai_data[$row['nama_pegawai']] = [
            "nip" => $row['nip'],
            "jabatan" => $row['jabatan'],
            "unit_kerja" => $row['unit_kerja'],
            "masa_kerja" => $row['masa_kerja'] ?? '-'
        ];
    }
}
$json_pegawai = json_encode($pegawai_data);
// // 1.5 LOGIKA AJAX UNTUK AMBIL SISA CUTI (Tambahkan di bagian atas)
if (isset($_GET['get_sisa_cuti']) && isset($_GET['nip'])) {
    $nip_query = $conn->real_escape_string($_GET['nip']);
    // Contoh query sisa cuti (sesuaikan dengan struktur tabel sisa_cuti Anda)
    $res_sisa = $conn->query("SELECT * FROM sisa_cuti WHERE nip = '$nip_query'");
    $data_sisa = $res_sisa->fetch_assoc();
    echo json_encode($data_sisa);
    exit;
}

// Tentukan jatah default per tahun
$jatah_tahunan = 12;

// Inisialisasi sisa cuti dengan nilai penuh
$sisa_2024 = $jatah_tahunan;
$sisa_2025 = $jatah_tahunan;
$sisa_2026 = $jatah_tahunan;

if (isset($_GET['get_sisa']) && isset($_GET['nip'])) {
    $nip_req = $conn->real_escape_string($_GET['nip']);
    
    // Hitung total penggunaan cuti per tahun yang sudah disetujui
    $query = "SELECT YEAR(tanggal_mulai) as tahun, SUM(lama_cuti_hari) as total 
              FROM pengajuan_cuti 
              WHERE nip = '$nip_req' AND status = 'Disetujui' 
              GROUP BY YEAR(tanggal_mulai)";
    
    $result = $conn->query($query);
    while ($row = $result->fetch_assoc()) {
        if ($row['tahun'] == 2024) $sisa_2024 -= $row['total'];
        if ($row['tahun'] == 2025) $sisa_2025 -= $row['total'];
        if ($row['tahun'] == 2026) $sisa_2026 -= $row['total'];
    }
    
    echo json_encode([
        '2024' => max(0, $sisa_2024),
        '2025' => max(0, $sisa_2025),
        '2026' => max(0, $sisa_2026)
    ]);
    exit;
}

// 2. LOGIKA SIMPAN DATA (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['nip'])) {
    // ... (kode simpan data Anda yang sudah ada sebelumnya) ...
    $nip = $conn->real_escape_string($_POST['nip']);
    $jenis_cuti = $conn->real_escape_string($_POST['jenis_cuti']);
    $alasan_cuti = $conn->real_escape_string($_POST['alasan_cuti']);
    $tanggal_mulai = $conn->real_escape_string($_POST['tanggal_mulai']);
    $tanggal_selesai = $conn->real_escape_string($_POST['tanggal_selesai']);
    $alamat_cuti = $conn->real_escape_string($_POST['alamat_cuti']);
    $telepon_cuti = $conn->real_escape_string($_POST['telepon_cuti']);
    $lama_cuti_hari = preg_replace('/[^0-9]/', '', $_POST['jumlah_hari_cuti']);
    
    $sql = "INSERT INTO pengajuan_cuti (nip, jenis_cuti, alasan_cuti, tanggal_mulai, tanggal_selesai, alamat_cuti, telepon_cuti, lama_cuti_hari, status, tanggal_pengajuan) 
            VALUES ('$nip', '$jenis_cuti', '$alasan_cuti', '$tanggal_mulai', '$tanggal_selesai', '$alamat_cuti', '$telepon_cuti', '$lama_cuti_hari', 'Menunggu', NOW())";
    
    if ($conn->query($sql) === TRUE) {
        $submission_status = 'success';
    } else {
        $submission_status = 'error';
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="apple-touch-icon" sizes="76x76" href="../assets/img/apple-icon.png">
  <link rel="icon" type="image/png" href="../assets/img/favicon.png">
  <title>
    CutiKPU | Pengajuan Cuti
  </title>
  <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,900" />
  <link href="../assets/css/nucleo-icons.css" rel="stylesheet" />
  <link href="../assets/css/nucleo-svg.css" rel="stylesheet" />
  <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
  <link id="pagestyle" href="../assets/css/material-dashboard.css?v=3.2.0" rel="stylesheet" />
  
  <style>
    /* Custom Styles DARI riwayat-cuti.php */
    :root{
      --kpu-red:#C70000;
    }
    .bg-gradient-kpu {
        background-color: var(--kpu-red) !important;
        background-image: linear-gradient(195deg, var(--kpu-red) 0%, #a80000 100%) !important;
    }
    .sidenav .nav-link.active.bg-gradient-kpu .nav-link-text {
        color: #fff;
    }
    .navbar-vertical .navbar-brand-img {
      max-height: 2.2rem;
    }
    
    /* Custom Form Styles untuk meniru FORMULIR PEMBERIAN CUTI.docx */
    .form-check-input { display: none !important; } 
    .custom-control-label:before { 
        content: "[ ]" !important; 
        display: inline-block; 
        width: 2.5em; 
        font-weight: normal; 
        color: ##C70000;
    } 
    .form-check input[type="radio"]:checked + .custom-control-label:before, 
    .form-check input[type="checkbox"]:checked + .custom-control-label:before { 
        content: "[ X ]" !important; 
        font-weight: bold; 
    }
    /* Grid untuk meniru layout form Word */
    .form-grid-2col > dt, .form-grid-2col > dd {
        padding: .5rem 0;
        margin-bottom: 0;
    }
    .form-grid-2col > dt {
        border-right: 1px solid #dee2e6;
        background-color: #f8f9fa;
        font-weight: 600;
    }
    .form-grid-2col > dd {
        border-right: 1px solid #dee2e6;
    }
    .form-row-border {
        border-bottom: 1px solid #dee2e6;
    }
    .form-box {
        border: 1px solid #dee2e6;
        padding: 0;
    }
    .form-box-header {
        background-color: #e9ecef;
        padding: .75rem;
        border-bottom: 1px solid #dee2e6;
        font-weight: bold;
    }
    .form-box-body {
        padding: .75rem;
    }

    .decision-row {
        display: flex;
        width: 100%;
        border-bottom: 1px solid #000;
    }
    .decision-item {
        flex: 1; /* Membagi 4 kolom sama rata */
        border-right: 1px solid #000;
        text-align: center;
        padding: 10px 5px;
    }
    .decision-item:last-child {
        border-right: none;
    }
    .decision-title {
        font-size: 11px;
        font-weight: bold;
        display: block;
        margin-bottom: 15px;
        min-height: 30px; /* Menjaga tinggi teks agar tetap sejajar */
    }
</style>
</style>
</head>

<body class="g-sidenav-show bg-gray-100">
  <aside class="sidenav navbar navbar-vertical navbar-expand-xs border-radius-lg fixed-start ms-2 bg-white my-2" id="sidenav-main">
    <div class="sidenav-header">
      <i class="fas fa-times p-3 cursor-pointer text-dark opacity-5 position-absolute end-0 top-0 d-none d-xl-none" aria-hidden="true" id="iconSidenav"></i>
       <a class="navbar-brand px-4 py-3 m-0" href="javascript:void(0);" target="_blank">
        <img src="../assets/img/LogoKPU.png" class="navbar-brand-img" width="26" height="26" alt="main_logo">
        <span class="ms-1 text-sm text-dark">CutiKPU</span>
      </a>
    </div>
    <hr class="horizontal dark mt-0 mb-2">
    <div class="collapse navbar-collapse w-auto " id="sidenav-collapse-main">
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link text-dark" href="../pages/dashboard.php">
            <i class="material-symbols-rounded opacity-5">dashboard</i>
            <span class="nav-link-text ms-1">Dashboard</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link active bg-gradient-kpu text-white" href="../pages/pengajuan-cuti.php">
            <i class="material-symbols-rounded opacity-5">event_note</i>
            <span class="nav-link-text ms-1">Pengajuan Cuti</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-dark" href="../pages/riwayat-cuti.php">
            <i class="material-symbols-rounded opacity-5">list_alt</i>
            <span class="nav-link-text ms-1">Riwayat Cuti</span>
          </a>
        </li>
           <li class="nav-item">
          <a class="nav-link text-dark" href="../pages/arsip-cuti.php">
            <i class="material-symbols-rounded opacity-5">folder_open</i>
            <span class="nav-link-text ms-1">Arsip Cuti</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-dark" href="../pages/sisa-cuti.php">
            <i class="material-symbols-rounded opacity-5">pending_actions</i>
            <span class="nav-link-text ms-1">Sisa Cuti</span>
          </a>
        </li>
          <li class="nav-item">
           <a class="nav-link text-dark" href="../pages/data-pegawai.php">
             <i class="material-symbols-rounded opacity-5">groups</i>
             <span class="nav-link-text ms-1">Data Pegawai</span>
           </a>
            </li>
    <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs text-dark font-weight-bolder opacity-5">Akun</h6>
        </li>
        <li class="nav-item">
          <a class="nav-link text-dark" href="../pages/profile.php">
            <i class="material-symbols-rounded opacity-5">person</i>
            <span class="nav-link-text ms-1">Profil</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-dark" href="../pages/sign-in.php">
            <i class="material-symbols-rounded opacity-5">login</i>
            <span class="nav-link-text ms-1">Keluar</span>
          </a>
        </li>
        </ul>
    </div>
    <div class="sidenav-footer position-absolute w-100 bottom-0 ">
      <div class="mx-3">
        <a class="btn bg-gradient-kpu w-100 kpu text-white" href="javascript:void(0);" type="button">Bantuan</a>
      </div>
    </div>
   
  </aside>

  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
    <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" data-scroll="true">
      <div class="container-fluid py-1 px-3">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb bg-transparent mb-0 pb-0 pt-1 px-0 me-sm-6 me-5">
            <li class="breadcrumb-item text-sm"><a class="opacity-5 text-dark" href="javascript:;">Pages</a></li>
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Pengajuan Cuti</li>
          </ol>
          <h6 class="font-weight-bolder mb-0 pb-0 pt-1 px-0 me-sm-6 me-5">Formulir Pengajuan Cuti Pegawai</h6>
          <p>Isi formulir berikut untuk mengajukan cuti</p>
        </nav>
        <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
          <div class="ms-md-auto pe-md-3 d-flex align-items-center">
            </div>
          <ul class="navbar-nav justify-content-end">
            <li class="nav-item d-flex align-items-center">
              <a href="../pages/profile.php" class="nav-link text-body font-weight-bold px-0">
                <i class="fa fa-user me-sm-1"></i>
                <span class="d-sm-inline d-none">Profil</span>
              </a>
            </li>
            <li class="nav-item d-xl-none ps-3 d-flex align-items-center">
              <a href="javascript:;" class="nav-link text-body p-0" id="iconNavbarSidenav">
                <div class="sidenav-toggler-inner">
                  <i class="sidenav-toggler-line"></i>
                  <i class="sidenav-toggler-line"></i>
                  <i class="sidenav-toggler-line"></i>
                </div>
              </a>
            </li>
          </ul>
        </div>
      </div>
    </nav>
    <div class="container-fluid py-0">
      <?php if ($submission_status === 'success'): ?>
      <div class="alert alert-success mx-4 no-print" role="alert">
        <strong>Berhasil!</strong> Pengajuan cuti Anda telah berhasil dikirim.
      </div>
      <?php elseif ($submission_status === 'error'): ?>
      <div class="alert alert-danger mx-4 no-print" role="alert">
        <strong>Gagal!</strong> Terjadi kesalahan saat menyimpan data ke database. Silakan periksa konfigurasi.
      </div>
      <?php elseif ($submission_status === 'db_error'): ?>
      <div class="alert alert-danger mx-4 no-print" role="alert">
        <strong>Koneksi Gagal!</strong> Pastikan server MySQL (XAMPP/Laragon) sedang berjalan. Error: <?php echo htmlspecialchars($db_error_message); ?>
      </div>
      <?php endif; ?>

      <div class="row">
        <div class="col-lg-12 col-md-10 mx-auto">
          <div class="card my-2">
            <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
              <div class="bg-gradient-kpu shadow-primary border-radius-lg pt-4 pb-3 d-flex justify-content-between align-items-center px-4">
                <h6 class="text-white text-capitalize ps-3 mb-0">Formulir Pengajuan Cuti Pegawai</h6>
                <div class="d-flex align-items-center">
                  <a class="btn btn-sm bg-white text-dark" href="riwayat-cuti.php"><i class="fas fa-list-alt me-1"></i> Lihat Riwayat</a>
                </div>
              </div>
            </div>

            <div class="card-body p-3">
              <form method="POST" action="pengajuan-cuti.php">

                <h6 class="font-weight-bolder text-dark mb-2">I. DATA PEGAWAI</h6>
<div class="form-box">
    <div class="row g-0 form-row-border">
        <div class="col-3 border-end p-2 text-sm text-secondary bg-gray-100">Nama</div>
        <div class="col-3 border-end p-2">
            <input class="form-control form-control-sm border-0 shadow-none" id="nama_pegawai_input" name="nama_pegawai" list="list-pegawai" placeholder="Ketik nama..." required>
            <datalist id="list-pegawai">
                <?php foreach ($pegawai_data as $nama => $d): ?>
                    <option value="<?php echo htmlspecialchars($nama); ?>">
                <?php endforeach; ?>
            </datalist>
        </div>
        <div class="col-3 border-end p-2 text-sm text-secondary bg-gray-100">NIP</div>
        <div class="col-3 p-2">
            <input type="text" class="form-control form-control-sm border-0 shadow-none" id="nip_input" name="nip" readonly placeholder="Otomatis">
        </div>
    </div>
    <div class="row g-0 form-row-border">
        <div class="col-3 border-end p-2 text-sm text-secondary bg-gray-100">Jabatan</div>
        <div class="col-3 border-end p-2">
            <input type="text" class="form-control form-control-sm border-0 shadow-none" id="jabatan_input" readonly placeholder="Otomatis">
        </div>
        <div class="col-3 border-end p-2 text-sm text-secondary bg-gray-100">Masa Kerja</div>
        <div class="col-3 p-2">
            <input type="text" class="form-control form-control-sm border-0 shadow-none" id="masa_kerja_input" readonly placeholder="Otomatis">
        </div></div>
                      <div class="row g-0">
                        <div class="col-3 border-end p-2 text-sm text-secondary bg-gray-100">Unit Kerja</div>
                        <div class="col-9 p-2">
                             <input type="text" class="form-control form-control-sm border-0 shadow-none" id="unit_kerja_input" readonly placeholder="Akan terisi otomatis">
                        </div>
                    </div>
                </div>

                
                <hr class="dark horizontal my-4">
                <h6 class="font-weight-bolder text-dark mb-2">II. JENIS CUTI YANG DIAMBIL**</h6>
                <div class="form-box p-3">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="radio" name="jenis_cuti" id="cuti_tahunan" value="Cuti Tahunan" required>
                                <label class="custom-control-label" for="cuti_tahunan">1. Cuti Tahunan</label>
                            </div>
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="radio" name="jenis_cuti" id="cuti_sakit" value="Cuti Sakit">
                                <label class="custom-control-label" for="cuti_sakit">3. Cuti Sakit</label>
                            </div>
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="radio" name="jenis_cuti" id="cuti_alasan_penting" value="Cuti Alasan Penting">
                                <label class="custom-control-label" for="cuti_alasan_penting">5. Cuti Karena Alasan Penting</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="radio" name="jenis_cuti" id="cuti_besar" value="Cuti Besar">
                                <label class="custom-control-label" for="cuti_besar">2. Cuti Besar</label>
                            </div>
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="radio" name="jenis_cuti" id="cuti_melahirkan" value="Cuti Melahirkan">
                                <label class="custom-control-label" for="cuti_melahirkan">4. Cuti Melahirkan</label>
                            </div>
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="radio" name="jenis_cuti" id="cuti_luar_tanggungan" value="Cuti di Luar Tanggungan Negara">
                                <label class="custom-control-label" for="cuti_luar_tanggungan">6. Cuti di Luar Tanggungan Negara</label>
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="dark horizontal my-4">

                <h6 class="font-weight-bolder text-dark mb-2">III. ALASAN CUTI</h6>
                <div class="form-box p-3 mb-3">
                    <div class="input-group input-group-static">
                        <textarea class="form-control" rows="2" name="alasan_cuti" placeholder="Masukkan alasan cuti Anda di sini." required></textarea>
                    </div>
                </div>

                <h6 class="font-weight-bolder text-dark mb-2">IV. LAMANYA CUTI</h6>
                <div class="form-box p-3">
                    <div class="row mb-2 align-items-center">
                        <div class="col-md-4 text-sm text-dark font-weight-bold">
                            Selama (Hari Kerja)
                        </div>
                        <div class="col-md-3">
                            <div class="input-group input-group-static">
                                <input type="text" class="form-control" name="jumlah_hari_cuti" id="total_hari_cuti_input" value="0 hari" readonly>
                            </div>
                        </div>
                        <div class="col-md-5 text-sm text-secondary">
                             <small>Tidak termasuk hari libur (Sabtu, Minggu, Libur Nasional)</small>
                        </div>
                    </div>
                    <div class="row align-items-center">
                        <div class="col-md-4 text-sm text-dark font-weight-bold">
                            Mulai Tanggal s/d
                        </div>
                        <div class="col-md-4">
                            <div class="input-group input-group-static">
                                <input type="date" class="form-control" name="tanggal_mulai" id="tanggal_mulai_input" onfocus="this.showPicker()" required>
                            </div>
                            <small class="text-secondary d-block">Tanggal Mulai</small>
                        </div>
                         <div class="col-md-4">
                            <div class="input-group input-group-static">
                                <input type="date" class="form-control" name="tanggal_selesai" id="tanggal_selesai_input" onfocus="this.showPicker()" required>
                            </div>
                            <small class="text-secondary d-block">Tanggal Selesai</small>
                        </div>
                    </div>
                </div>
                
                <hr class="dark horizontal my-4">

                <h6 class="font-weight-bolder text-dark mb-2">V. CATATAN CUTI***</h6>
                <div class="form-box">
                    <div class="row g-0">
                        <div class="col-md-6 border-end">
                            <div class="form-box-header">CUTI TAHUNAN</div>
                            <div class="form-box-body p-2">
                                <div class="row g-0 text-xs font-weight-bold border-bottom pb-1 mb-2 text-center">
                                    <div class="col-4">Tahun</div>
                                    <div class="col-4">Sisa (Hari)</div>
                                    <div class="col-4">Keterangan</div>
                                </div>
                                <div class="row g-0 text-xs text-center mb-1">
                                    <div class="col-4"><?php echo $prev_year_2; ?></div>
                                    <div class="col-4" id="sisa_cuti_T2">-- hari</div>
                                    <div class="col-4">-</div>
                                </div>
                                <div class="row g-0 text-xs text-center mb-1">
                                    <div class="col-4"><?php echo $prev_year_1; ?></div>
                                    <div class="col-4" id="sisa_cuti_T1">-- hari</div>
                                    <div class="col-4">-</div>
                                </div>
                                <div class="row g-0 text-xs text-center mb-1">
                                    <div class="col-4"><?php echo $current_year; ?></div>
                                    <div class="col-4" id="sisa_cuti_T">-- hari</div>
                                    <div class="col-4">-</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-box-header">JENIS CUTI LAIN</div>
                            <div class="form-box-body p-2 text-xs">
                                <p class="mb-1">CUTI BESAR: <span class="font-weight-bold">--</span></p>
                                <p class="mb-1">CUTI SAKIT: <span class="font-weight-bold">--</span></p>
                                <p class="mb-1">CUTI MELAHIRKAN: <span class="font-weight-bold">--</span></p>
                                <p class="mb-1">CUTI KARENA ALASAN PENTING: <span class="font-weight-bold">--</span></p>
                                <p class="mb-1">CUTI DI LUAR TANGGUNGAN NEGARA: <span class="font-weight-bold">--</span></p>
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="dark horizontal my-4">
                
                <h6 class="font-weight-bolder text-dark mb-2">VI. ALAMAT SELAMA MENJALANKAN CUTI</h6>
                <div class="form-box">
                    <div class="row g-0 form-row-border">
                        <div class="col-md-2 border-end p-2 text-sm text-secondary bg-gray-100">Alamat Cuti</div>
                        <div class="col-md-10 p-2">
                             <div class="input-group input-group-static">
                                <textarea class="form-control border-0 shadow-none" rows="2" name="alamat_cuti" placeholder="Alamat lengkap selama menjalankan cuti." required></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="row g-0">
                        <div class="col-md-2 border-end p-2 text-sm text-secondary bg-gray-100">TELP</div>
                        <div class="col-md-10 p-2">
                            <div class="input-group input-group-static">
                                <input type="tel" class="form-control border-0 shadow-none" name="telepon_cuti" placeholder="Cth: 0812xxxxxx" required>
                            </div>
                        </div>
                    </div>
                </div> <P></P><P></P>
<h6 class="font-weight-bolder text-dark mb-2">VII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI**</h6>
<div class="form-box">
    <div class="decision-row">
        <div class="decision-item">
            <span class="decision-title">DISETUJUI</span>
            <div class="form-check d-inline-block ps-0">
                <input class="form-check-input" type="radio" name="keputusan" id="k1" value="DISETUJUI">
                <label class="custom-control-label" for="k1"></label>
            </div>
        </div>
        
        <div class="decision-item">
            <span class="decision-title">PERUBAHAN****</span>
            <div class="form-check d-inline-block ps-0">
                <input class="form-check-input" type="radio" name="keputusan" id="k2" value="PERUBAHAN">
                <label class="custom-control-label" for="k2"></label>
            </div>
        </div>

        <div class="decision-item">
            <span class="decision-title">DITANGGUHKAN****</span>
            <div class="form-check d-inline-block ps-0">
                <input class="form-check-input" type="radio" name="keputusan" id="k3" value="DITANGGUHKAN">
                <label class="custom-control-label" for="k3"></label>
            </div>
        </div>

        <div class="decision-item">
            <span class="decision-title">TIDAK DISETUJUI****</span>
            <div class="form-check d-inline-block ps-0">
                <input class="form-check-input" type="radio" name="keputusan" id="k4" value="TIDAK DISETUJUI">
                <label class="custom-control-label" for="k4"></label>
            </div>
        </div>
    </div>
    
    <div class="row g-0" style="min-height: 150px;">
        <div class="col-7"></div>
        <div class="col-5 p-3 text-center" style="font-size: 13px;">
            Bengkulu, <?= date('d F Y') ?><br>
            <strong>Sekretaris,</strong>
            <br><br><br><br><br>
            <strong><u>Kemas Mohammad Ajir</u></strong><br>
            NIP. 197906202008011003
        </div>
    </div>
</div>

<div class="text-end mt-4">
    <button type="submit" class="btn bg-gradient-dark">Simpan Pengajuan</button>
</div>
    </div></div>
      
      <footer class="footer py-4">
        <div class="container-fluid">
          <div class="row align-items-center justify-content-lg-between">
            <div class="col-lg-6 mb-lg-0 mb-4">
              <div class="copyright text-center text-sm text-muted text-lg-start">
                © <script>document.write(new Date().getFullYear())</script>, dibuat dengan <i class="fa fa-heart"></i> oleh Tim KPU.
              </div>
            </div>
          </div>
        </div>
      </footer>
    </div>
  </main>

  <script src="../assets/js/core/popper.min.js"></script>
  <script src="../assets/js/core/bootstrap.min.js"></script>
  <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
  <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
  <script async defer src="https://buttons.github.io/buttons.js"></script>
  <script src="../assets/js/material-dashboard.min.js?v=3.2.0"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dataPegawai = <?php echo $json_pegawai; ?>;
    
    // Elemen Input
    const namaInput = document.getElementById('nama_pegawai_input');
    const nipInput = document.getElementById('nip_input');
    const tglMulai = document.getElementById('tanggal_mulai_input');
    const tglSelesai = document.getElementById('tanggal_selesai_input');
    const totalHari = document.getElementById('total_hari_cuti_input');

    
    // 1. AUTO-FILL DATA PEGAWAI & SISA CUTI
    namaInput.addEventListener('input', function() {
        const data = dataPegawai[this.value];
        if (data) {
            nipInput.value = data.nip;
            document.getElementById('jabatan_input').value = data.jabatan;
            document.getElementById('unit_kerja_input').value = data.unit_kerja;
            document.getElementById('masa_kerja_input').value = data.masa_kerja;

            // Ambil Sisa Cuti via AJAX
            fetch(`pengajuan-cuti.php?get_sisa_cuti=1&nip=${data.nip}`)
                .then(response => response.json())
                .then(sisa => {
                    if(sisa) {
                        document.getElementById('sisa_cuti_T2').innerText = (sisa.tahun_n2 || 0) + ' hari';
                        document.getElementById('sisa_cuti_T1').innerText = (sisa.tahun_n1 || 0) + ' hari';
                        document.getElementById('sisa_cuti_T').innerText = (sisa.tahun_n || 0) + ' hari';
                    }
                });
        }
    });

    // 2. HITUNG JUMLAH HARI (OTOMATIS)
    function hitungHariKerja() {
        const d1 = new Date(tglMulai.value);
        const d2 = new Date(tglSelesai.value);

        if (d1 && d2 && d2 >= d1) {
            let count = 0;
            let curDate = new Date(d1.getTime());
            while (curDate <= d2) {
                const dayOfWeek = curDate.getDay();
                if (dayOfWeek !== 0 && dayOfWeek !== 6) count++; // Lewati Minggu (0) & Sabtu (6)
                curDate.setDate(curDate.getDate() + 1);
            }
            totalHari.value = count + " hari";
        } else {
            totalHari.value = "0 hari";
        }
    }

    tglMulai.addEventListener('change', hitungHariKerja);
    tglSelesai.addEventListener('change', hitungHariKerja);
});
</script>
</body>

</html>