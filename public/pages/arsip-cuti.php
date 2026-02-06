<?php
session_start();
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_cutikpu";

$conn = new mysqli($servername, $username, $password, $dbname);

$target_dir = "../uploads/arsip/";
if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }

$message = "";

// --- LOGIKA HAPUS ARSIP ---
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $res = $conn->query("SELECT nama_file FROM arsip_cuti WHERE id_arsip = '$id'");
    $data = $res->fetch_assoc();
    if ($data) {
        if(file_exists($target_dir . $data['nama_file'])) {
            unlink($target_dir . $data['nama_file']); 
        }
        $conn->query("DELETE FROM arsip_cuti WHERE id_arsip = '$id'");
        $message = "Arsip berhasil dihapus.";
    }
}

// --- LOGIKA UPLOAD ARSIP ---
if (isset($_POST['submit_upload'])) {
    $file_name = basename($_FILES["fileToUpload"]["name"]);
    $unique_name = time() . "_" . $file_name;
    $target_file = $target_dir . $unique_name;
    
    $no_urut = $_POST['no_surat_input'];
    $no_surat_full = "Nomor: " . $no_urut . "/SDM.06.3-Kt/17/3/2026";
    
    $tgl_surat = $_POST['tanggal_surat'];
    $deskripsi = $_POST['deskripsi'] ?? '-';
    $nip = $_SESSION['nip'] ?? '1768228346';

    if (move_uploaded_file($_FILES["fileToUpload"]["tmp_name"], $target_file)) {
        $sql = "INSERT INTO arsip_cuti (nama_file, deskripsi, no_surat, tanggal_surat, nip_pengunggah) 
                VALUES ('$unique_name', '$deskripsi', '$no_surat_full', '$tgl_surat', '$nip')";
        if ($conn->query($sql)) { $message = "Arsip berhasil disimpan!"; }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>CutiKPU | Arsip Dokumen</title>
  <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,900" />
  <link id="pagestyle" href="../assets/css/material-dashboard.css?v=3.2.0" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
  <style>
    .form-container { background: white; border: 1px solid #dee2e6; padding: 0; }
    .form-header-red { background: #cc0000; color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; }
    .section-title { font-weight: bold; background: #f8f9fa; padding: 10px 15px; border-top: 1px solid #dee2e6; border-bottom: 1px solid #dee2e6; font-size: 0.85rem; color: #344767; }
    .custom-table { width: 100%; border-collapse: collapse; }
    .custom-table td { border: 1px solid #dee2e6; padding: 12px 15px; font-size: 0.85rem; }
    .label-cell { background-color: #fcfcfc; width: 20%; color: #344767; font-weight: 600; }
    .bg-gradient-kpu { background-image: linear-gradient(195deg, #cc0000 0%, #990000 100%); }
  </style>
</head>

<body class="g-sidenav-show bg-gray-100">
  <aside class="sidenav navbar-vertical navbar-expand-xs border-radius-lg fixed-start ms-2 bg-white my-2" id="sidenav-main">
    <div class="sidenav-header">
      <i class="fas fa-times p-3 cursor-pointer text-dark opacity-5 position-absolute end-0 top-0 d-none d-xl-none" aria-hidden="true" id="iconSidenav"></i>
      <a class="navbar-brand px-4 py-3 m-0" href="javascript:void(0);">
        <img src="../assets/img/LogoKPU.png" class="navbar-brand-img" width="26" height="26" alt="main_logo">
        <span class="ms-1 text-sm text-dark">CutiKPU</span>
      </a>
    </div>
    <hr class="horizontal dark mt-0 mb-2">
    <div class="collapse navbar-collapse w-auto" id="sidenav-collapse-main">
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
          <a class="nav-link active bg-gradient-kpu text-white" href="../pages/arsip-cuti.php">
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
          <a class="nav-link text-dark" href="data-pegawai.php">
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
  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
    <nav class="navbar navbar-main navbar-expand-lg px-0 mx-3 shadow-none border-radius-xl" id="navbarBlur" data-scroll="true">
      <div class="container-fluid py-1 px-3">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb bg-transparent mb-0 pb-0 pt-1 px-0 me-sm-6 me-5">
            <li class="breadcrumb-item text-sm"><a class="opacity-5 text-dark" href="javascript:;">Halaman</a></li>
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Arsip Dokumen</li>
          </ol>
           <h6 class="font-weight-bolder mb-0 pb-0 pt-1 px-0 me-sm-6 me-5">Arisp Dokumen Cuti Pegawai</h6>
        </nav>
      </div>
    </nav>
    <div class="container-fluid py-4">
      <?php if($message != ""): ?>
        <div class="alert alert-success text-white text-sm" role="alert"><?php echo $message; ?></div>
      <?php endif; ?>

      <div class="form-container shadow-sm border-radius-lg bg-white">
        <div class="form-header-red border-radius-top-start-lg border-radius-top-end-lg">
          <h6 class="text-white mb-0">Manajemen Arsip Dokumen Cuti</h6>
          <a href="riwayat-cuti.php" class="btn btn-sm btn-outline-white mb-0" style="border: 1px solid white; color: white;">Lihat Riwayat</a>
        </div>

        <div class="section-title text-uppercase">I. UNGGAH DOKUMEN BARU</div>
        <form action="" method="post" enctype="multipart/form-data">
          <table class="custom-table">
            <tr>
              <td class="label-cell">Nomor Surat</td>
              <td>
                <div class="d-flex align-items-center">
                  <span class="text-xs me-2">Nomor:</span>
                  <input type="text" name="no_surat_input" placeholder="1" class="form-control form-control-sm border p-1 text-center" style="width: 50px;" required>
                  <span class="text-xs ms-2">/SDM.06.3-Kt/17/3/2026</span>
                </div>
              </td>
              <td class="label-cell">Tanggal Surat</td>
              <td><input type="date" name="tanggal_surat" class="form-control form-control-sm border p-1" required></td>
            </tr>
            <tr>
              <td class="label-cell">Pilih File</td>
              <td><input type="file" name="fileToUpload" class="form-control form-control-sm border-0" required></td>
              <td class="label-cell">Keterangan</td>
              <td><input type="text" name="deskripsi" class="form-control border-0 px-0" placeholder="Ketik keterangan..."></td>
            </tr>
          </table>
          <div class="p-3 text-end border-top">
            <button type="submit" name="submit_upload" class="btn bg-gradient-kpu text-white mb-0">Simpan Arsip</button>
          </div>
        </form>

        <div class="section-title text-uppercase">II. DAFTAR ARSIP TERSIMPAN</div>
        <div class="table-responsive">
          <table class="table align-items-center mb-0">
            <thead class="bg-light">
              <tr>
                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Nomor & Keterangan</th>
                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">Tgl Surat</th>
                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $result = $conn->query("SELECT * FROM arsip_cuti ORDER BY id_arsip DESC");
              while($row = $result->fetch_assoc()):
              ?>
              <tr>
                <td>
                  <div class="d-flex px-3 py-2">
                    <div class="d-flex flex-column">
                      <h6 class="mb-0 text-sm"><?php echo htmlspecialchars($row['no_surat']); ?></h6>
                      <p class="text-xs text-secondary mb-0"><?php echo htmlspecialchars($row['deskripsi']); ?></p>
                    </div>
                  </div>
                </td>
                <td class="text-center text-sm font-weight-bold">
                  <?php echo date('d/m/Y', strtotime($row['tanggal_surat'])); ?>
                </td>
                <td class="text-center">
                  <a href="../uploads/arsip/<?php echo $row['nama_file']; ?>" class="btn btn-link text-info p-0 px-2 mb-0" download>
                    <i class="material-symbols-rounded text-sm">download</i>
                  </a>
                  <a href="?hapus=<?php echo $row['id_arsip']; ?>" class="btn btn-link text-danger p-0 px-2 mb-0" onclick="return confirm('Hapus arsip ini?')">
                    <i class="material-symbols-rounded text-sm">delete</i>
                  </a>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
  
  <script src="../assets/js/core/bootstrap.min.js"></script>
  <script src="../assets/js/material-dashboard.min.js?v=3.2.0"></script>
</body>
</html>