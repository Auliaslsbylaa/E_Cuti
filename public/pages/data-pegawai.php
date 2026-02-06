<?php
// =================================================================================
// BLOK PHP UNTUK KONEKSI DATABASE DAN OPERASI CRUD
// =================================================================================
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_cutikpu";

$conn = @new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Koneksi Gagal: " . $conn->connect_error);
}

// START: LOGIKA TAMBAH PEGAWAI (TAMBAHKAN INI)
// ---------------------------------------------------------------------------------
$conn = @new mysqli($servername, $username, $password, $dbname);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'tambah') {
    $nip = $_POST['nip'];
    $nama = $_POST['nama_pegawai'];
    $jabatan = $_POST['jabatan'];
    $unit = $_POST['unit_kerja'];
    $masa_kerja = $_POST['masa_kerja'];

    // Validasi sederhana agar tidak kosong
    if (!empty($nip) && !empty($nama)) {
        $sql_insert = "INSERT INTO pegawai (nip, nama_pegawai, jabatan, unit_kerja, masa_kerja) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql_insert);
        $stmt->bind_param("sssss", $nip, $nama, $jabatan, $unit, $masa_kerja);
        
        if ($stmt->execute()) {
            // Jika berhasil, refresh halaman dengan pesan sukses
            header("Location: data-pegawai.php?status=success&msg=Data pegawai " . urlencode($nama) . " berhasil disimpan!");
            exit;
        } else {
            $db_error_message = "Gagal menyimpan ke database: " . $conn->error;
        }
        $stmt->close();
    }
}
// --- START: LOGIKA EDIT PEGAWAI ---
// Ubah action di form modal edit Anda agar mengarah ke data-pegawai.php saja supaya simpel
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'edit') {
    $nip = $_POST['nip'];
    $nama = $_POST['nama_pegawai'];
    $jabatan = $_POST['jabatan'];
    $unit = $_POST['unit_kerja'];
    
    $sql_upd = "UPDATE pegawai SET nama_pegawai=?, jabatan=?, unit_kerja=? WHERE nip=?";
    $stmt = $conn->prepare($sql_upd);
    $stmt->bind_param("ssss", $nama, $jabatan, $unit, $nip);
    
    if ($stmt->execute()) {
        header("Location: data-pegawai.php?status=success&msg=Data $nama berhasil diperbarui");
    } else {
        header("Location: data-pegawai.php?status=danger&msg=Gagal update data");
    }
    exit;
}

// --- START: LOGIKA HAPUS PEGAWAI ---
if (isset($_GET['delete_nip'])) {
    $nip_del = $_GET['delete_nip'];
    $sql_del = "DELETE FROM pegawai WHERE nip = ?";
    $stmt = $conn->prepare($sql_del);
    $stmt->bind_param("s", $nip_del);
    if ($stmt->execute()) {
        header("Location: data-pegawai.php?status=success&msg=Pegawai berhasil dihapus");
    }
    exit;}
// 2. PENYIAPAN DATA TAMPILAN
// ---------------------------------------------------------------------------------
$search_query = $_GET['search'] ?? ''; 
$filter_unit = $_GET['unit'] ?? '';
$status_type = $_GET['status'] ?? '';
$status_message = $_GET['msg'] ?? '';

// Perbaikan Error: Definisikan $filter_active agar tidak undefined
$filter_active = !empty($search_query) || !empty($filter_unit);

// Ambil list unit kerja untuk dropdown
$list_unit_kerja = [];
$res_u = $conn->query("SELECT DISTINCT unit_kerja FROM pegawai WHERE unit_kerja != '' ORDER BY unit_kerja ASC");
if ($res_u) { 
    while ($row = $res_u->fetch_assoc()) { $list_unit_kerja[] = $row['unit_kerja']; } 
}

// Query Utama (Gunakan alias 'nama' secara konsisten untuk memperbaiki error array key)
$where = " WHERE 1=1 ";
if (!empty($filter_unit)) $where .= " AND p.unit_kerja = '" . $conn->real_escape_string($filter_unit) . "'";
if (!empty($search_query)) $where .= " AND (p.nip LIKE '%$search_query%' OR p.nama_pegawai LIKE '%$search_query%')";

$sql_utama = "SELECT p.nip, p.nama_pegawai AS nama, p.jabatan, p.unit_kerja, p.masa_kerja 
              FROM pegawai p $where ORDER BY p.nama_pegawai ASC";
$result = $conn->query($sql_utama);
$data_pegawai = [];
if ($result) { 
    while($row = $result->fetch_assoc()) { $data_pegawai[] = $row; } 
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="apple-touch-icon" sizes="76x76" href="../assets/img/apple-icon.png">
  <link rel="icon" type="image/png" href="../assets/img/favicon.png">
  <title>CutiKPU | Data Pegawai</title> 
  
  <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,900" />
  <link href="../assets/css/nucleo-icons.css" rel="stylesheet" />
  <link href="../assets/css/nucleo-svg.css" rel="stylesheet" />
  <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
  <link id="pagestyle" href="../assets/css/material-dashboard.css?v=3.2.0" rel="stylesheet" />

  <style>
    /* KPU Customizations for Material Dashboard (SESUAI DENGAN RIWAYAT CUTI) */
    :root{
      --kpu-red:#C70000;
    }
    
    /* Override Material Dashboard primary color for KPU Red */
    .bg-gradient-kpu {
        background-color: var(--kpu-red) !important;
        background-image: linear-gradient(195deg, var(--kpu-red) 0%, #a80000 100%) !important;
    }
    
    /* Tambahan CSS untuk Desain Modal Baru */
    .text-kpu-red {
        color: var(--kpu-red) !important;
    }
    .border-start.border-5 {
        border-left-width: 5px !important;
    }
    .modal-footer .btn.bg-gradient-warning {
        color: #fff !important;
    }
    .modal-header .btn-close {
        padding: 0.5rem 0.5rem; 
        margin: -0.5rem -0.5rem -0.5rem auto;
    }
    .modal .list-group-item {
        border-left: none;
        border-right: none;
    }
    /* Mengatasi konflik CSS bawaan template untuk list item di modal */
    #detailPegawaiModal .list-group-item:first-child {
        border-top: none !important;
    }
    #detailPegawaiModal .list-group-item:last-child {
        border-bottom: none !important;
    }
    
    /* Styling untuk Modal Edit yang lebih formal (dibuat lebih rapi) */
    #editPegawaiModal .modal-content, #tambahPegawaiModal .modal-content {
        border-radius: 0.5rem;
    }
    #editPegawaiModal .modal-header, #tambahPegawaiModal .modal-header {
        border-bottom: 1px solid #e9ecef;
        background-color: #f8f9fa; /* Latar belakang abu-abu terang */
    }
    #editPegawaiModal .modal-title, #tambahPegawaiModal .modal-title {
        font-weight: 600;
        color: #344767;
    }
    #editPegawaiModal .input-group-outline label, #tambahPegawaiModal .input-group-outline label {
        font-weight: 500;
    }
    /* Style untuk NIP yang Disabled */
    #editPegawaiModal #editNip[disabled] {
        background-color: #f0f0f0; 
        font-weight: 600;
    }
/* Membuat label input group static lebih terlihat profesional */
.input-group-static label {
    color: #495057 !important;
    font-weight: 600 !important;
    font-size: 0.75rem !important;
    text-transform: uppercase;
    margin-bottom: 5px;
}

.input-group-static input, 
.input-group-static select, 
.input-group-static textarea {
    border: 1px solid #d2d6da !important;
    border-radius: 4px !important;
    padding: 8px 12px !important;
}

.input-group-static input:focus {
    border: 1px solid #C70000 !important;
    box-shadow: 0 0 0 2px rgba(199, 0, 0, 0.1) !important;
}

.bg-light {
    background-color: #f8f9fa !important;
}
    /* Sidebar text color adjustments */
    .sidenav .nav-link.active.bg-gradient-kpu .nav-link-text {
        color: #fff;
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

    /* Action Buttons */
    .btn-action {
        padding: .4rem .6rem;
        font-size: .65rem;
        margin: 0 2px;
        min-width: 80px;
        font-weight: 600;
        border-radius: 0.375rem;
    }
    .btn-action.detail { background-color:#e0f7fa; color:#006064; }
    .btn-action.edit { background-color:#fff3e0; color:#ff9800; }
    .btn-action.delete { background-color:#ffebee; color:#d32f2f; }
    
    .modal .input-group-outline select {
        padding: 0.5rem 0.75rem !important;
    }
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
          <a class="nav-link text-dark" href="dashboard.php">
            <i class="material-symbols-rounded opacity-5">dashboard</i>
            <span class="nav-link-text ms-1">Dashboard</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-dark" href="pengajuan-cuti.php">
            <i class="material-symbols-rounded opacity-5">event_note</i>
            <span class="nav-link-text ms-1">Pengajuan Cuti</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-dark" href="riwayat-cuti.php">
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
          <a class="nav-link text-dark" href="sisa-cuti.php">
            <i class="material-symbols-rounded opacity-5">pending_actions</i>
            <span class="nav-link-text ms-1">Sisa Cuti</span>
          </a>
        </li>
         <li class="nav-item">
          <a class="nav-link active bg-gradient-kpu text-white"href="data-pegawai.php">
            <i class="material-symbols-rounded opacity-5">groups</i>
            <span class="nav-link-text ms-1">Data Pegawai</span>
          </a>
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
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Data Pegawai</li>
          </ol>
          <h6 class="font-weight-bolder mb-0 pb-0 pt-1 px-0 me-sm-6 me-5">Manajemen Data Pegawai</h6>
          <!-- <p>Lihat, cari, dan kelola data seluruh pegawai</p> -->
        </nav>
      </div>
    </nav>
    <div class="container-fluid py-4">
      
      <?php if ($status_message): ?>
        <div class="alert alert-<?php echo ($status_type == 'success') ? 'success' : 'danger'; ?> alert-dismissible text-white" role="alert">
          <span class="text-sm"><?php echo htmlspecialchars($status_message); ?></span>
          <button type="button" class="btn-close text-lg py-3 opacity-10" data-bs-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
      <?php endif; ?>

      <div class="row">
        <div class="col-12">
          <div class="card my-0">
            
            <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
              <div class="bg-gradient-kpu shadow-primary border-radius-lg pt-4 pb-3 d-flex justify-content-between align-items-center px-4">
                <h6 class="text-white text-capitalize ps-3 mb-0">Daftar Pegawai Aktif</h6>
                <div class="d-flex align-items-center">
                    <button type="button" class="btn btn-sm bg-white text-dark mb-0" data-bs-toggle="modal" data-bs-target="#tambahPegawaiModal">
                        <i class="fas fa-plus me-1"></i> Tambah Pegawai
                    </button>
                </div>
              </div>
            </div>

            <div class="card-body px-0 pb-2">
              
              <form method="GET" action="data-pegawai.php" class="p-3 pt-0">
                <p class="text-sm mb-1"><span class="font-weight-bold ms-1">Filter Data Pegawai</span></p>
                <div class="row g-2 align-items-end">
                    
                    <div class="col-lg-5 col-md-6 col-sm-12">
                        <div class="input-group input-group-outline <?php echo $is_search_filled_class; ?>">
                            <input id="search" name="search" type="text" class="form-control" value="<?php echo htmlspecialchars($search_query); ?>" placeholder="Cari NIP atau Nama Pegawai">
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-4 col-sm-12">
                        <div class="input-group input-group-outline is-filled">
                            <select id="filterUnit" name="unit" class="form-control">
                                <option value="" class="text-dark">-- Semua Unit Kerja --</option>
                                <?php foreach ($list_unit_kerja as $unit): ?>
                                    <option value="<?php echo htmlspecialchars($unit); ?>" <?php echo ($filter_unit == $unit) ? 'selected' : ''; ?>><?php echo htmlspecialchars($unit); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-2 col-sm-12 d-flex align-items-end">
                        <button type="submit" class="btn bg-gradient-primary btn-sm mb-0 me-2" style="height: 40px;">Filter</button>
                        <?php if ($filter_active): ?>
                            <a class="btn btn-outline-secondary btn-sm mb-0" href="data-pegawai.php" style="height: 40px;">Reset</a>
                        <?php endif; ?>
                    </div>
                </div>
              </form>
              
              <div class="table-responsive p-0">
                <table class="table align-items-center mb-0">
                  <thead>
                    <tr>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-4" style="width:15%;">NIP</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Nama</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Jabatan</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7" style="width:25%;">Unit Kerja</th>
                      <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7" style="width:20%;">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($data_pegawai)): ?>
                      <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                          Tidak ada data pegawai yang ditemukan.
                        </td>
                      </tr>
                    <?php else: ?>
                      <?php foreach ($data_pegawai as $pegawai): ?>
                        <tr>
                          <td>
                            <p class="text-xs font-weight-bolder mb-0 ps-4"><?php echo htmlspecialchars($pegawai['nip']); ?></p>
                          </td>
                          <td>
                            <p class="text-sm font-weight-bold mb-0"><?php echo htmlspecialchars($pegawai['nama']); ?></p>
                          </td>
                            <td>
                            <p class="text-xs text-secondary mb-0"><?php echo htmlspecialchars($pegawai['jabatan']); ?></p>
                          </td>
                          <td>
                            <p class="text-xs font-weight-bold mb-0 text-secondary"><?php echo htmlspecialchars($pegawai['unit_kerja']); ?></p>
                          </td>
                          <td class="align-middle text-center">
                            
                            <button class="btn btn-action detail btn-detail-pegawai"
                                     data-bs-toggle="modal"
                                     data-bs-target="#detailPegawaiModal"
                                     data-nip="<?php echo htmlspecialchars($pegawai['nip']); ?>"
                                     data-nama="<?php echo htmlspecialchars($pegawai['nama']); ?>"
                                     data-jabatan="<?php echo htmlspecialchars($pegawai['jabatan']); ?>"
                                     data-unit="<?php echo htmlspecialchars($pegawai['unit_kerja']); ?>"
                                     data-masa-kerja="<?php echo htmlspecialchars($pegawai['masa_kerja']); ?>"
                                     >
                                <i class="fa fa-eye me-1"></i> Detail
                            </button>
                            <button class="btn btn-action edit btn-edit-pegawai"
                                     data-bs-toggle="modal"
                                     data-bs-target="#editPegawaiModal"
                                     data-nip="<?php echo htmlspecialchars($pegawai['nip']); ?>"
                                     data-nama="<?php echo htmlspecialchars($pegawai['nama']); ?>"
                                     data-jabatan="<?php echo htmlspecialchars($pegawai['jabatan']); ?>"
                                     data-unit="<?php echo htmlspecialchars($pegawai['unit_kerja']); ?>"
                                     data-telp="<?php echo htmlspecialchars($pegawai['masa_kerja'] ?? ''); ?>"
                              >
                                <i class="fa fa-edit me-1"></i> Edit
                            </button>
                           <a class="btn btn-action delete" href="data-pegawai.php?delete_nip=<?php echo $pegawai['nip']; ?>" onclick="return confirm('Yakin hapus?');">
                              <i class="fa fa-trash me-1"></i> Hapus
                            </a>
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
      </div>
    </div>
  </main>

 <div class="modal fade" id="tambahPegawaiModal" tabindex="-1" role="dialog" aria-labelledby="tambahPegawaiModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document"> 
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="tambahPegawaiModalLabel"><i class="fas fa-user-plus me-2 text-kpu-red"></i> Tambah Pegawai Baru</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form action="data-pegawai.php" method="POST">

    <input type="hidden" name="action" value="tambah"> 
  
          <div class="modal-body p-4">
            
            <h6 class="text-sm font-weight-bold mb-3 text-dark"><i class="fas fa-id-card me-1 text-kpu-red"></i> Identitas Pegawai</h6>
            
            <div class="input-group input-group-static mb-3">
              <label>NIP (Nomor Induk Pegawai)</label>
              <input type="text" name="nip" class="form-control" placeholder="Contoh: 199001..." required>
            </div>

            <div class="input-group input-group-static mb-3">
              <label>Nama Pegawai Lengkap</label>
              <input type="text" name="nama_pegawai" class="form-control" placeholder="Masukkan nama tanpa gelar" required>
            </div>

            <h6 class="text-sm font-weight-bold mb-3 mt-4 text-dark border-top pt-3"><i class="fas fa-briefcase me-1 text-kpu-red"></i> Penempatan & Masa Kerja</h6>

            <div class="row">
                <div class="col-md-6">
                    <div class="input-group input-group-static mb-3">
                      <label>Jabatan</label>
                      <input type="text" name="jabatan" class="form-control" placeholder="Contoh: Staf Teknis" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="input-group input-group-static mb-3">
                      <label>Unit Kerja</label>
                      <select name="unit_kerja" class="form-control" required>
    <option value="">Pilih Unit Kerja</option>
    <option value="Bagian Teknis">Bagian Perencanaan, Data dan Informasi</option>
    <option value="Bagian Hukum">Bagian Partisipasi Hubungan Masyarakat dan Sumber Daya Manusia</option>
    <option value="Bagian Umum">Bagian Umum dan Logistik</option>
    <option value="Bagian Teknis">Bagian Keuangan</option>
    <option value="Bagian Teknis">Bagian Teknis Penyelenggaraan Pemilu</option>
    <option value="Bagian Teknis">Bagian Hukum</option>
    
    <?php foreach ($list_unit_kerja as $unit): ?>
        <option value="<?= htmlspecialchars($unit); ?>"><?= htmlspecialchars($unit); ?></option>
    <?php endforeach; ?>
</select>
                    </div>
                </div>
            </div>

            <div class="input-group input-group-static mb-3">
              <label>Masa Kerja (Input Manual)</label>
              <input type="text" name="masa_kerja" class="form-control" placeholder="Contoh: 10 Tahun 5 Bulan" required>
              <small class="text-muted" style="font-size: 0.7rem;">* Ketikkan durasi masa kerja secara manual.</small>
            </div>

          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn bg-gradient-kpu btn-sm">Simpan</button>
          </div>
        </form>
      </div>
    </div>
</div>

  <div class="modal fade" id="detailPegawaiModal" tabindex="-1" role="dialog" aria-labelledby="detailPegawaiModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document"> 
      <div class="modal-content">
        <div class="modal-header bg-gradient-kpu border-0">
          <h5 class="modal-title text-white" id="detailPegawaiModalLabel"><i class="fas fa-id-card-alt me-2"></i> Detail Data Pegawai</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
            <span aria-hidden="true" class="text-white">&times;</span>
          </button>
        </div>
        <div class="modal-body p-4">
          
          <div class="d-flex align-items-center mb-4 pb-2 border-bottom">
            <div class="me-3">
              <span class="material-symbols-rounded text-kpu-red" style="font-size: 48px; color: #C70000 !important;">account_circle</span>
            </div>
            <div>
              <h4 id="detailNama" class="font-weight-bolder text-dark mb-0">-</h4>
              <p class="text-muted text-sm mb-0"><i class="fas fa-fingerprint me-1"></i> NIP: <span id="detailNip"> - </span></p>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-4">
              <div class="card card-plain h-100">
                <div class="card-header p-0">
                  <h6 class="text-sm text-uppercase font-weight-bold mb-1 text-kpu-red"><i class="fas fa-briefcase me-1"></i> Informasi Kepegawaian</h6>
                </div>
                <div class="card-body p-0 pt-2">
                  <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0 pt-2 pb-2">
                      <span class="text-sm text-muted">Jabatan</span>
                      <span id="detailJabatanList" class="text-dark font-weight-bold text-sm text-end">-</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0 pt-2 pb-2">
                      <span class="text-sm text-muted">Unit Kerja</span>
                      <span id="detailUnit" class="text-dark font-weight-bold text-sm text-end">-</span>
                    </li>
                  </ul>
                </div>
              </div>
            </div>

            <div class="col-md-6 mb-4">
              <div class="card card-plain h-100">
                <div class="card-header p-0">
                  <h6 class="text-sm text-uppercase font-weight-bold mb-1 text-kpu-red"><i class="fas fa-map-marked-alt me-1"></i> Masa Kerja</h6>
                </div>
                <div class="card-body p-0 pt-2">
                  <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0 pt-2 pb-2">
                      <span class="text-sm text-muted">Masa Kerja</span>
                      <span id="detailMasaKerja" class="text-dark text-sm text-end">-</span>
                    </li>
                    <!-- <li class="list-group-item d-flex justify-content-between align-items-center px-0 pt-2 pb-2">
                      <span class="text-sm text-muted">No. Telepon</span>
                      <span id="detailTelp" class="text-dark text-sm text-end">-</span>
                    </li>
                    <li class="list-group-item px-0 pt-2 pb-2">
                      <span class="text-sm text-muted d-block mb-1">Alamat Lengkap</span>
                      <span id="detailAlamat" class="text-dark text-sm d-block text-wrap">-</span>
                    </li> -->
                  </ul>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer justify-content-start pt-0">
          <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="editPegawaiModal" tabindex="-1" role="dialog" aria-labelledby="editPegawaiModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document"> 
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-gray-100">
                <h5 class="modal-title font-weight-bolder text-dark" id="editPegawaiModalLabel">
                    <i class="fas fa-user-edit me-2 text-kpu-red"></i> Edit Profil Pegawai
                </h5>
                <button type="button" class="btn-close text-dark" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            
            <form id="formEditPegawai" method="POST" action="data-pegawai.php">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" id="editNipHidden" name="nip">

                <div class="modal-body p-4">
                    <div class="mb-4">
                        <h6 class="text-xs text-uppercase text-muted font-weight-bolder opacity-7 mb-3">
                            <i class="fas fa-id-card me-1"></i> Identitas Utama
                        </h6>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="input-group input-group-static mb-3">
                                    <label>NIP (Nomor Induk Pegawai)</label>
                                    <input type="text" class="form-control bg-light ps-2" id="editNip" disabled style="font-weight: 600; color: #344767;">
                                    <small class="text-xs text-muted mt-1">* NIP tidak dapat diubah (Unique ID)</small>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="input-group input-group-static mb-3">
                                    <label>Nama Lengkap Pegawai</label>
                                    <input type="text" class="form-control ps-2" id="editNama" name="nama_pegawai" placeholder="Masukkan Nama Lengkap" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h6 class="text-xs text-uppercase text-muted font-weight-bolder opacity-7 mb-3">
                            <i class="fas fa-briefcase me-1"></i> Penempatan Kerja
                        </h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="input-group input-group-static mb-3">
                                    <label>Jabatan</label>
                                    <input type="text" class="form-control ps-2" id="editJabatan" name="jabatan" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="input-group input-group-static mb-3">
                                    <label>Unit Kerja</label>
                                    <select class="form-control ps-2" id="editUnit" name="unit_kerja" required>
                                        <option value="">Pilih Unit Kerja</option>
                                        <?php foreach ($list_unit_kerja as $unit): ?>
                                            <option value="<?= htmlspecialchars($unit); ?>"><?= htmlspecialchars($unit); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <!-- <h6 class="text-xs text-uppercase text-muted font-weight-bolder opacity-7 mb-3">
                            <i class="fas fa-address-book me-1"></i> Informasi Kontak
                        </h6> -->
                        <div class="input-group input-group-static mb-3">
                            <label>Masa Kerja</label>
                            <input type="text" class="form-control ps-2" id="editTelp" name="masakerja" placeholder="Contoh: 0 Tahun 7 Bulan">
                        </div>
                     
                    </div>
                </div>

                <div class="modal-footer bg-gray-100">
                    <button type="button" class="btn btn-link text-secondary mb-0" data-bs-dismiss="modal">Batalkan</button>
                    <button type="submit" class="btn bg-gradient-kpu mb-0">
                        <i class="fas fa-save me-2"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

  <script src="../assets/js/core/popper.min.js"></script>
  <script src="../assets/js/core/bootstrap.min.js"></script>
  <script src="../assets/js/material-dashboard.min.js?v=3.2.0"></script>
  
  <script>
    // JS UNTUK MODAL DETAIL & EDIT (SESUAI LOGIKA ANDA)
    document.addEventListener('DOMContentLoaded', function () {
        const detailPegawaiModal = document.getElementById('detailPegawaiModal');
        detailPegawaiModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget; 
            this.querySelector('#detailNama').textContent = button.getAttribute('data-nama');
            this.querySelector('#detailNip').textContent = button.getAttribute('data-nip');
            this.querySelector('#detailJabatanList').textContent = button.getAttribute('data-jabatan');
            this.querySelector('#detailUnit').textContent = button.getAttribute('data-unit');
            this.querySelector('#detailMasaKerja').textContent = button.getAttribute('data-masa-kerja');
            this.querySelector('#detailTelp').textContent = button.getAttribute('data-telp') || '-';
            this.querySelector('#detailAlamat').textContent = button.getAttribute('data-alamat') || '-';
        });

        const editPegawaiModal = document.getElementById('editPegawaiModal');
        editPegawaiModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget; 
            document.getElementById('editNip').value = button.getAttribute('data-nip');
            document.getElementById('editNipHidden').value = button.getAttribute('data-nip');
            document.getElementById('editNama').value = button.getAttribute('data-nama');
            document.getElementById('editJabatan').value = button.getAttribute('data-jabatan');
            document.getElementById('editUnit').value = button.getAttribute('data-unit');
            document.getElementById('editTelp').value = button.getAttribute('data-telp');
            document.getElementById('editAlamat').value = button.getAttribute('data-alamat');
        });
    });
  </script>
</body>
</html>