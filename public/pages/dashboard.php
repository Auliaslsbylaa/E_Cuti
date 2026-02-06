<?php
// =================================================================================
// BLOK PHP UNTUK SESI, KONEKSI DATABASE, DAN PENGAMBILAN DATA DASHBOARD
// =================================================================================

session_start();

// ---------------------------------------------------------------------------------
// START: KONFIGURASI DATABASE
// ---------------------------------------------------------------------------------
$servername = "localhost";
$username = "root";     
$password = "";         
$dbname = "db_cutikpu"; 
// ---------------------------------------------------------------------------------

// Konstanta & Variabel Default
$db_error_index = false;

// Variabel Dashboard Baru (Default 0/Empty)
$pengajuan_hari_ini = 0;
$pegawai_sedang_cuti = 0;
$total_hari_disetujui = 0;
$latest_pengajuan = [];
$latest_aktivitas = [];

$conn = @new mysqli($servername, $username, $password, $dbname); 
if ($conn->connect_error) {
    $db_error_index = true;
}

if (!$db_error_index) {
    $nip_user = $_SESSION['nip'] ?? null;
    $tahun_saat_ini = date('Y');
    $hari_ini = date('Y-m-d');

    // ---------------------------------------------------------------------------------
    // B. DATA CARD UTAMA (Global)
    // ---------------------------------------------------------------------------------

    // 1. Pengajuan Hari Ini
    $sql_hari_ini = "SELECT COUNT(id_cuti) AS total FROM pengajuan_cuti WHERE DATE(tanggal_pengajuan) = '{$hari_ini}'";
    $result_hari_ini = $conn->query($sql_hari_ini);
    if ($result_hari_ini) {
        $row = $result_hari_ini->fetch_assoc();
        $pengajuan_hari_ini = $row['total'];
    }

    // 2. Pegawai Sedang Cuti (Hari Ini) 
    $sql_sedang_cuti = "
        SELECT COUNT(DISTINCT nip) AS total 
        FROM pengajuan_cuti 
        WHERE 
            '{$hari_ini}' BETWEEN tanggal_mulai AND tanggal_selesai 
            AND status = 'Disetujui'
            AND jenis_cuti NOT IN ('Cuti Bersalin', 'Cuti Besar')
    ";
    $result_sedang_cuti = $conn->query($sql_sedang_cuti);
    if ($result_sedang_cuti) {
        $row = $result_sedang_cuti->fetch_assoc();
        $pegawai_sedang_cuti = $row['total'];
    }

    // 3. Total Cuti Disetujui (Tahun Ini)
    $sql_total_disetujui = "
        SELECT COALESCE(SUM(lama_cuti_hari), 0) AS total 
        FROM pengajuan_cuti 
        WHERE status = 'Disetujui' AND YEAR(tanggal_mulai) = '{$tahun_saat_ini}'
    ";
    $result_total_disetujui = $conn->query($sql_total_disetujui);
    if ($result_total_disetujui) {
        $row = $result_total_disetujui->fetch_assoc();
        $total_hari_disetujui = number_format($row['total'], 0, ',', '.'); 
    }

    // ---------------------------------------------------------------------------------
    // C. DATA TABEL & AKTIVITAS TERBARU
    // ---------------------------------------------------------------------------------
    
    // 1. Pengajuan Cuti Terbaru (Limit 5)
    $sql_latest = "
        SELECT 
            pc.jenis_cuti, 
            pc.lama_cuti_hari, 
            pc.status, 
            p.nama_pegawai AS nama /* PERBAIKAN KOLOM */
        FROM pengajuan_cuti pc
        JOIN pegawai p ON pc.nip = p.nip
        ORDER BY pc.tanggal_pengajuan DESC
        LIMIT 5
    ";
    $result_latest = $conn->query($sql_latest);
    if ($result_latest) {
        while ($row = $result_latest->fetch_assoc()) {
            $latest_pengajuan[] = $row;
        }
    }
    
    // 2. Aktivitas Terbaru (Timeline, Limit 5)
    $sql_aktivitas = "
        SELECT 
            p.nama_pegawai AS nama, /* PERBAIKAN KOLOM */
            pc.status, 
            pc.jenis_cuti, 
            pc.tanggal_pengajuan,
            pc.tanggal_persetujuan_atasan AS tanggal_persetujuan 
        FROM pengajuan_cuti pc
        JOIN pegawai p ON pc.nip = p.nip
        WHERE pc.status != 'Menunggu'
        ORDER BY 
            COALESCE(pc.tanggal_persetujuan_atasan, pc.tanggal_pengajuan) DESC 
        LIMIT 5
    ";
    $result_aktivitas = $conn->query($sql_aktivitas);
    if ($result_aktivitas) {
        while ($row = $result_aktivitas->fetch_assoc()) {
            $latest_aktivitas[] = $row;
        }
    }
    
    $conn->close();
}

// Fungsi bantu untuk format waktu
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'tahun',
        'm' => 'bulan',
        'w' => 'minggu',
        'd' => 'hari',
        'h' => 'jam',
        'i' => 'menit',
        's' => 'detik',
    );
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? '' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' yang lalu' : 'baru saja';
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
    CutiKPU Dashboard
  </title>
  <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,900" />
  <link href="../assets/css/nucleo-icons.css" rel="stylesheet" />
  <link href="../assets/css/nucleo-svg.css" rel="stylesheet" />
  <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
  <link id="pagestyle" href="../assets/css/material-dashboard.css?v=3.2.0" rel="stylesheet" />
<style>
        /* KPU Customizations for Material Dashboard */
        :root{
            --kpu-red:#C70000;
            /* Tambahkan definisi warna untuk loader/accent */
            --kpu-dark-red: #A00000;
            --kpu-light-red: #fde8e8;
        }
        .text-kpu { color: var(--kpu-dark-red) !important; }
        
        /* DEFINISI WARNA MERAH KPU */
        .bg-gradient-kpu {
            background-color: var(--kpu-red) !important;
            background-image: linear-gradient(195deg, var(--kpu-red) 0%, #a80000 100%) !important;
        }
        
        /* SIDEBAR TEXT ACTIVE COLOR */
        .sidenav .nav-link.active.bg-gradient-kpu .nav-link-text {
            color: #fff;
        }
        
        /* Custom button actions for table (START NEW CSS) */
        .btn-action {
            padding: 0.3rem 0.6rem !important; /* Smaller size */
            font-size: 0.75rem !important; /* Smaller text */
            font-weight: 500 !important;
            margin-right: 0.5rem !important; /* Spacing */
            border-radius: 0.5rem !important;
            transition: all 0.2s;
            border: 1px solid transparent;
            line-height: 1.5; /* Ensure icon alignment */
            display: inline-flex;
            align-items: center;
            text-align: center;
            white-space: nowrap; /* Prevent breaking action button text */
        }
        .btn-action i {
            font-size: 0.8rem; /* Smaller icon */
            margin-right: 0.25rem;
        }
        .btn-action:hover {
            opacity: 0.85;
            transform: translateY(-1px);
        }

        /* Style variants based on action */
        /* DETAIL (Info color) */
        .btn-action.detail {
            background-color: #e9f5ff; /* Light blue/info background */
            color: #17a2b8; 
            border-color: #c9e7f4;
        }
        /* DOWNLOAD (Primary color) */
        .btn-action.download {
            background-color: #e0f0ff; 
            color: #007bff; 
            border-color: #c6e0ff;
        }
        /* EDIT (Warning color) */
        .btn-action.edit {
            background-color: #fffbe6; 
            color: #ffc107; 
            border-color: #ffefb8;
        }
        /* PROSES (Success color) */
        .btn-action.process {
            background-color: #d4edda;
            color: #28a745; 
            border-color: #c3e6cb;
        }
        /* HAPUS (Danger color) */
        .btn-action.delete {
            background-color: #f8d7da;
            color: #dc3545; 
            border-color: #f5c6cb;
        }
        .align-middle.d-flex {
            flex-wrap: wrap; /* Allow buttons to wrap if space is small */
            align-items: center;
        }
        .align-middle.d-flex > * {
            margin-bottom: 4px; /* Slight bottom margin for wrapping */
        }
        /* Custom button actions for table (END NEW CSS) */
        
        /* Autocomplete styles for visibility on top of MD elements */
        .suggestions { position:relative; }
        .suggestions-list { 
            position:absolute; 
            z-index:100;
            background:#fff; 
            width:100%; 
            border:1px solid #ddd; 
            border-radius:.375rem; 
            margin-top:2px; 
            max-height:220px; 
            overflow:auto; 
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        .suggestions-list > div {
            padding: 8px 12px;
            cursor: pointer;
            font-size: 0.875rem;
        }
        .suggestions-list > div:hover {
            background-color: #f1f5f9;
        }

        /* Table styling for compact data display */
        .table > :not(caption) > * > * {
            padding: 0.75rem 1rem;
        }
        .table tbody td {
            font-size: 0.875rem;
        }
        .table thead th {
            text-transform: uppercase;
            font-size: 0.7rem;
            font-weight: 700;
            color: #6c757d;
        }
        .navbar-vertical .navbar-brand-img {
          max-height: 2.2rem;
        }

        /* Modal Styling */
        .modal-content {
            border-radius: .75rem;
        }
        /* Pastikan header modal memiliki background gradient-kpu untuk kontras */
        .modal-header {
            background-image: linear-gradient(195deg, var(--kpu-dark-red) 0%, var(--kpu-red) 100%) !important;
            border-bottom: none;
            padding: 1.5rem 2rem;
        }
        /* Close button in the custom header */
        .modal .btn-close {
            filter: invert(1) grayscale(100%) brightness(200%); /* Membuat ikon putih */
        }
    </style>
</head>

<body class="g-sidenav-show  bg-gray-100">
  <aside class="sidenav navbar-vertical navbar-expand-xs border-radius-lg fixed-start ms-2  bg-white my-2" id="sidenav-main">
    <div class="sidenav-header">
      <i class="fas fa-times p-3 cursor-pointer text-dark opacity-5 position-absolute end-0 top-0 d-none d-xl-none" aria-hidden="true" id="iconSidenav"></i>
      <a class="navbar-brand px-4 py-3 m-0" href="javascript:void(0);" target="_blank">
        <img src="../assets/img/LogoKPU.png" class="navbar-brand-img" width="26" height="26" alt="main_logo">
        <span class="ms-1 text-sm text-dark">CutiKPU</span>
      </a>
    </div>
    <hr class="horizontal dark mt-0 mb-2">
    <div class="collapse navbar-collapse  w-auto " id="sidenav-collapse-main">
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link active bg-gradient-kpu text-dark" href="../pages/dashboard.php">
            <i class="material-symbols-rounded opacity-5">dashboard</i>
            <span class="nav-link-text ms-1">Dashboard</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-dark" href="../pages/pengajuan-cuti.php">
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
    <nav class="navbar navbar-main navbar-expand-lg px-0 mx-3 shadow-none border-radius-xl" id="navbarBlur" data-scroll="true">
      <div class="container-fluid py-1 px-3">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb bg-transparent mb-0 pb-0 pt-1 px-0 me-sm-6 me-5">
            <li class="breadcrumb-item text-sm"><a class="opacity-5 text-dark" href="javascript:;">Halaman</a></li>
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Dashboard</li>
          </ol>
        </nav>
        <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
          <div class="ms-md-auto pe-md-3 d-flex align-items-center">
            <div class="input-group input-group-outline">
              <label class="form-label">Cari...</label>
              <input type="text" class="form-control">
            </div>
          </div>
          <ul class="navbar-nav d-flex align-items-center  justify-content-end">
            <li class="nav-item d-xl-none ps-3 d-flex align-items-center">
              <a href="javascript:;" class="nav-link text-body p-0" id="iconNavbarSidenav">
                <div class="sidenav-toggler-inner">
                  <i class="sidenav-toggler-line"></i>
                  <i class="sidenav-toggler-line"></i>
                  <i class="sidenav-toggler-line"></i>
                </div>
              </a>
            </li>
            <li class="nav-item px-3 d-flex align-items-center">
              <a href="javascript:;" class="nav-link text-body p-0">
                <i class="material-symbols-rounded fixed-plugin-button-nav">settings</i>
              </a>
            </li>
            <li class="nav-item dropdown pe-3 d-flex align-items-center">
              <a href="javascript:;" class="nav-link text-body p-0" id="dropdownMenuButton" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="material-symbols-rounded">notifications</i>
              </a>
              <ul class="dropdown-menu  dropdown-menu-end  px-2 py-3 me-sm-n4" aria-labelledby="dropdownMenuButton">
                <li class="text-center">
                    <p class="text-xs text-secondary mb-0">Tidak ada notifikasi baru.</p>
                </li>
              </ul>
            </li>
            <li class="nav-item d-flex align-items-center">
              <a href="../pages/sign-in.php" class="nav-link text-body font-weight-bold px-0">
                <i class="material-symbols-rounded">account_circle</i>
                <span class="d-sm-inline d-none">Masuk</span>
              </a>
            </li>
          </ul>
        </div>
      </div>
    </nav>
    <div class="container-fluid py-2">
      <?php if ($db_error_index): ?>
        <div class="alert alert-danger text-white mb-4" role="alert">
            <strong>Kesalahan Database!</strong> Gagal terhubung atau mengambil data.
        </div>
      <?php endif; ?>
      <div class="row">
        <div class="ms-3">
          <h3 class="mb-0 h4 font-weight-bolder">Dashboard CutiKPU</h3>
          <p class="mb-4">
            Ringkasan Pengajuan Cuti dan Status Pegawai.
          </p>
        </div>
        <div class="col-xl-4 col-sm-6 mb-xl-0 mb-4">
          <div class="card">
            <div class="card-header p-2 ps-3">
              <div class="d-flex justify-content-between">
                <div>
                  <p class="text-sm mb-0 text-capitalize">Pengajuan Hari Ini</p>
                  <h4 class="mb-0"><?php echo $pengajuan_hari_ini; ?> Permintaan</h4>
                </div>
                <div class="icon icon-md icon-shape bg-gradient-dark shadow-dark shadow text-center border-radius-lg">
                  <i class="material-symbols-rounded opacity-10">person_add</i>
                </div>
              </div>
            </div>
            <hr class="dark horizontal my-0">
            <div class="card-footer p-2 ps-3">
              <p class="mb-0 text-sm">Status pada tanggal <?php echo date('d F Y'); ?></p> 
            </div>
          </div>
        </div>
        <div class="col-xl-4 col-sm-6 mb-xl-0 mb-4">
          <div class="card">
            <div class="card-header p-2 ps-3">
              <div class="d-flex justify-content-between">
                <div>
                  <p class="text-sm mb-0 text-capitalize">Pegawai Sedang Cuti</p>
                  <h4 class="mb-0"><?php echo $pegawai_sedang_cuti; ?> Orang</h4>
                </div>
                <div class="icon icon-md icon-shape bg-gradient-dark shadow-dark shadow text-center border-radius-lg">
                  <i class="material-symbols-rounded opacity-10">group_off</i>
                </div>
              </div>
            </div>
            <hr class="dark horizontal my-0">
            <div class="card-footer p-2 ps-3">
              <p class="mb-0 text-sm">Sedang cuti hari ini</p>
            </div>
          </div>
        </div>
        <div class="col-xl-4 col-sm-6">
          <div class="card">
            <div class="card-header p-2 ps-3">
              <div class="d-flex justify-content-between">
                <div>
                  <p class="text-sm mb-0 text-capitalize">Total Cuti Disetujui</p>
                  <h4 class="mb-0"><?php echo $total_hari_disetujui; ?> Hari</h4>
                </div>
                <div class="icon icon-md icon-shape bg-gradient-dark shadow-dark shadow text-center border-radius-lg">
                  <i class="material-symbols-rounded opacity-10">done_all</i>
                </div>
              </div>
            </div>
            <hr class="dark horizontal my-0">
            <div class="card-footer p-2 ps-3">
              <p class="mb-0 text-sm">Total cuti tahun <?php echo date('Y'); ?></p>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-lg-4 col-md-6 mt-4 mb-4">
          <div class="card">
            <div class="card-body">
              <h6 class="mb-0 ">Jumlah Pengajuan Cuti</h6>
              <p class="text-sm ">Performa Mingguan Terakhir</p>
              <div class="pe-2">
                <div class="chart">
                  <canvas id="chart-bars" class="chart-canvas" height="170"></canvas>
                </div>
              </div>
              <hr class="dark horizontal">
              <div class="d-flex ">
                <i class="material-symbols-rounded text-sm my-auto me-1">schedule</i>
                <p class="mb-0 text-sm"> data dummy, diperbarui 2 hari lalu </p>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-4 col-md-6 mt-4 mb-4">
          <div class="card ">
            <div class="card-body">
              <h6 class="mb-0 "> Tren Cuti Per Bulan </h6>
              <p class="text-sm "> (<span class="font-weight-bolder">Data Dummy</span>) Perkiraan data. </p>
              <div class="pe-2">
                <div class="chart">
                  <canvas id="chart-line" class="chart-canvas" height="170"></canvas>
                </div>
              </div>
              <hr class="dark horizontal">
              <div class="d-flex ">
                <i class="material-symbols-rounded text-sm my-auto me-1">schedule</i>
                <p class="mb-0 text-sm"> data dummy, diperbarui 4 menit lalu </p>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-4 mt-4 mb-3">
          <div class="card">
            <div class="card-body">
              <h6 class="mb-0 ">Status Cuti Ditolak/Disetujui</h6>
              <p class="text-sm ">Rasio Keputusan</p>
              <div class="pe-2">
                <div class="chart">
                  <canvas id="chart-line-tasks" class="chart-canvas" height="170"></canvas>
                </div>
              </div>
              <hr class="dark horizontal">
              <div class="d-flex ">
                <i class="material-symbols-rounded text-sm my-auto me-1">schedule</i>
                <p class="mb-0 text-sm"> data dummy, baru saja diperbarui</p>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="row mb-4">
        <div class="col-lg-8 col-md-6 mb-md-0 mb-4">
          <div class="card">
            <div class="card-header pb-0">
              <div class="row">
                <div class="col-lg-6 col-7">
                  <h6>Pengajuan Cuti Terbaru</h6>
                  <p class="text-sm mb-0">
                    <i class="fa fa-info-circle text-info" aria-hidden="true"></i>
                    <span class="font-weight-bold ms-1">Menampilkan 5 data</span> pengajuan terakhir.
                  </p>
                </div>
                <div class="col-lg-6 col-5 my-auto text-end">
                  <div class="dropdown float-lg-end pe-4">
                    <a class="cursor-pointer" href="../pages/riwayat-cuti.php">
                      <i class="fa fa-arrow-right text-secondary"></i>
                      <span class="text-xs">Lihat Semua</span>
                    </a>
                  </div>
                </div>
              </div>
            </div>
            <div class="card-body px-0 pb-2">
              <div class="table-responsive">
                <table class="table align-items-center mb-0">
                  <thead>
                    <tr>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Pegawai</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Jenis Cuti</th>
                      <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">lama_cuti_hari</th>
                      <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($latest_pengajuan)): ?>
                    <tr>
                        <td colspan="4" class="text-center text-sm text-secondary">Belum ada pengajuan cuti yang tercatat.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($latest_pengajuan as $data): ?>
                    <tr>
                      <td>
                        <div class="d-flex px-2 py-1">
                          <div class="d-flex flex-column justify-content-center">
                            <h6 class="mb-0 text-sm"><?php echo htmlspecialchars($data['nama']); ?></h6>
                          </div>
                        </div>
                      </td>
                      <td>
                        <span class="text-xs font-weight-bold"><?php echo htmlspecialchars($data['jenis_cuti']); ?></span>
                      </td>
                      <td class="align-middle text-center text-sm">
                        <span class="text-xs font-weight-bold">
                            <?php 
                                $lama_cuti_hari = $data['lama_cuti_hari'];
                                if (strpos($data['jenis_cuti'], 'Bersalin') !== false) {
                                    echo "3 Bulan";
                                } elseif ($lama_cuti_hari > 0) {
                                    echo $lama_cuti_hari . " Hari";
                                } else {
                                    echo "Tidak Terdefinisi";
                                }
                            ?>
                        </span>
                      </td>
                      <td class="align-middle">
                        <div class="progress-wrapper w-75 mx-auto">
                            <?php
                                $status_text = htmlspecialchars($data['status']);
                                $badge_class = 'bg-gradient-secondary'; 
                                if ($status_text == 'Disetujui') {
                                    $badge_class = 'bg-gradient-success';
                                } elseif ($status_text == 'Ditolak') {
                                    $badge_class = 'bg-gradient-danger';
                                } elseif ($status_text == 'Menunggu') {
                                    $badge_class = 'bg-gradient-info';
                                }
                            ?>
                          <span class="badge badge-sm <?php echo $badge_class; ?>"><?php echo $status_text; ?></span>
                        </div>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-4 col-md-6">
          <div class="card h-100">
            <div class="card-header pb-0">
              <h6>Aktivitas Terbaru</h6>
              <p class="text-sm">
                <i class="fa fa-clock-o text-success" aria-hidden="true"></i>
                <span class="font-weight-bold">Keputusan Terbaru</span>
              </p>
            </div>
            <div class="card-body p-3">
              <div class="timeline timeline-one-side">
                <?php if (empty($latest_aktivitas)): ?>
                  <div class="timeline-block mb-3">
                    <div class="timeline-content">
                        <h6 class="text-dark text-sm font-weight-bold mb-0">Belum ada aktivitas persetujuan/penolakan cuti.</h6>
                    </div>
                  </div>
                <?php endif; ?>

                <?php 
                foreach ($latest_aktivitas as $aktivitas):
                    $is_approved = $aktivitas['status'] == 'Disetujui';
                    $is_rejected = $aktivitas['status'] == 'Ditolak';
                    $icon_class = $is_approved ? 'text-success' : ($is_rejected ? 'text-danger' : 'text-info');
                    $icon_material = $is_approved ? 'done' : ($is_rejected ? 'close' : 'notifications');
                    $timestamp = $aktivitas['tanggal_persetujuan'] ?? $aktivitas['tanggal_pengajuan'];
                ?>
                <div class="timeline-block mb-3">
                  <span class="timeline-step">
                    <i class="material-symbols-rounded <?php echo $icon_class; ?> text-gradient"><?php echo $icon_material; ?></i>
                  </span>
                  <div class="timeline-content">
                    <h6 class="text-dark text-sm font-weight-bold mb-0">
                        <?php 
                            if ($is_approved || $is_rejected) {
                                echo htmlspecialchars($aktivitas['jenis_cuti']) . " " . htmlspecialchars($aktivitas['status']) . " (" . htmlspecialchars($aktivitas['nama']) . ")";
                            } 
                        ?>
                    </h6>
                    <p class="text-secondary font-weight-bold text-xs mt-1 mb-0"><?php echo time_elapsed_string($timestamp); ?></p>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
      <footer class="footer py-4  ">
        <div class="container-fluid">
          <div class="row align-items-center justify-content-lg-between">
            <div class="col-lg-6 mb-lg-0 mb-4">
              <div class="copyright text-center text-sm text-muted text-lg-start">
                © <script>
                  document.write(new Date().getFullYear())
                </script>,
                Aplikasi CutiKPU.
              </div>
            </div>
            <div class="col-lg-6">
              <ul class="nav nav-footer justify-content-center justify-content-lg-end">
                <li class="nav-item">
                  <a href="javascript:void(0)" class="nav-link text-muted" target="_blank">Bantuan</a>
                </li>
              </ul>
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
  <script src="../assets/js/plugins/chartjs.min.js"></script>
  <script>
    // Konfigurasi Chart (Data tetap dummy karena memerlukan agregasi kompleks)
    // Chart 1: Pengajuan Cuti (Weekly)
    var ctx = document.getElementById("chart-bars").getContext("2d");

    new Chart(ctx, {
      type: "bar",
      data: {
        labels: ["Sen", "Sel", "Rab", "Kam", "Jum", "Sab", "Ming"],
        datasets: [{
          label: "Pengajuan",
          tension: 0.4,
          borderWidth: 0,
          borderRadius: 4,
          borderSkipped: false,
          backgroundColor: "#43A047", 
          data: [5, 4, 2, 3, 5, 1, 0], 
          barThickness: 'flex'
        }, ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            display: false,
          }
        },
        interaction: {
          intersect: false,
          mode: 'index',
        },
        scales: {
          y: {
            grid: {
              drawBorder: false,
              display: true,
              drawOnChartArea: true,
              drawTicks: false,
              borderDash: [5, 5],
              color: '#e5e5e5'
            },
            ticks: {
              suggestedMin: 0,
              suggestedMax: 10,
              beginAtZero: true,
              padding: 10,
              font: {
                size: 14,
                lineHeight: 2
              },
              color: "#737373"
            },
          },
          x: {
            grid: {
              drawBorder: false,
              display: false,
              drawOnChartArea: false,
              drawTicks: false,
              borderDash: [5, 5]
            },
            ticks: {
              display: true,
              color: '#737373',
              padding: 10,
              font: {
                size: 14,
                lineHeight: 2
              },
            }
          },
        },
      },
    });


    // Chart 2: Tren Cuti Per Bulan
    var ctx2 = document.getElementById("chart-line").getContext("2d");

    new Chart(ctx2, {
      type: "line",
      data: {
        labels: ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"],
        datasets: [{
          label: "Jumlah Cuti (Hari)",
          tension: 0,
          borderWidth: 2,
          pointRadius: 3,
          pointBackgroundColor: "#43A047",
          pointBorderColor: "transparent",
          borderColor: "#43A047",
          backgroundColor: "transparent",
          fill: true,
          data: [120, 230, 130, 440, 250, 360, 270, 180, 90, 300, 310, 220],
          maxBarThickness: 6

        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            display: false,
          },
          tooltip: {
            callbacks: {
              title: function(context) {
                const fullMonths = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
                return fullMonths[context[0].dataIndex];
              }
            }
          }
        },
        interaction: {
          intersect: false,
          mode: 'index',
        },
        scales: {
          y: {
            grid: {
              drawBorder: false,
              display: true,
              drawOnChartArea: true,
              drawTicks: false,
              borderDash: [4, 4],
              color: '#e5e5e5'
            },
            ticks: {
              display: true,
              color: '#737373',
              padding: 10,
              font: {
                size: 12,
                lineHeight: 2
              },
            }
          },
          x: {
            grid: {
              drawBorder: false,
              display: false,
              drawOnChartArea: false,
              drawTicks: false,
              borderDash: [5, 5]
            },
            ticks: {
              display: true,
              color: '#737373',
              padding: 10,
              font: {
                size: 12,
                lineHeight: 2
              },
            }
          },
        },
      },
    });

    // Chart 3: Status Cuti Ditolak/Disetujui
    var ctx3 = document.getElementById("chart-line-tasks").getContext("2d");

    new Chart(ctx3, {
      type: "line",
      data: {
        labels: ["Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"],
        datasets: [{
          label: "Disetujui",
          tension: 0,
          borderWidth: 2,
          pointRadius: 3,
          pointBackgroundColor: "#43A047",
          pointBorderColor: "transparent",
          borderColor: "#43A047",
          backgroundColor: "transparent",
          fill: true,
          data: [50, 40, 300, 220, 500, 250, 400, 230, 500],
          maxBarThickness: 6

        },
        {
          label: "Ditolak",
          tension: 0,
          borderWidth: 2,
          pointRadius: 3,
          pointBackgroundColor: "#FF5252", 
          pointBorderColor: "transparent",
          borderColor: "#FF5252",
          backgroundColor: "transparent",
          fill: true,
          data: [10, 5, 20, 15, 30, 12, 25, 10, 35], 
          maxBarThickness: 6
        }
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            display: true,
            position: 'top',
          }
        },
        interaction: {
          intersect: false,
          mode: 'index',
        },
        scales: {
          y: {
            grid: {
              drawBorder: false,
              display: true,
              drawOnChartArea: true,
              drawTicks: false,
              borderDash: [4, 4],
              color: '#e5e5e5'
            },
            ticks: {
              display: true,
              padding: 10,
              color: '#737373',
              font: {
                size: 14,
                lineHeight: 2
              },
            }
          },
          x: {
            grid: {
              drawBorder: false,
              display: false,
              drawOnChartArea: false,
              drawTicks: false,
              borderDash: [4, 4]
            },
            ticks: {
              display: true,
              color: '#737373',
              padding: 10,
              font: {
                size: 14,
                lineHeight: 2
              },
            }
          },
        },
      },
    });
  </script>
  <script>
    var win = navigator.platform.indexOf('Win') > -1;
    if (win && document.querySelector('#sidenav-scrollbar')) {
      var options = {
        damping: '0.5'
      }
      Scrollbar.init(document.querySelector('#sidenav-scrollbar'), options);
    }
  </script>
  <script async defer src="https://buttons.github.io/buttons.js"></script>
  <script src="../assets/js/material-dashboard.min.js?v=3.2.0"></script>
</body>

</html>