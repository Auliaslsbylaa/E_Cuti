<?php
// =================================================================================
// BLOK PHP UNTUK KONEKSI DATABASE DAN PENGAMBILAN DATA RIWAYAT CUTI
// =================================================================================

// ---------------------------------------------------------------------------------
// START: KONFIGURASI DAN LOGIKA DATABASE
// ---------------------------------------------------------------------------------
$servername = "localhost";
$username = "root";     // Sesuaikan jika Anda menggunakan username lain
$password = "";         // Sesuaikan jika Anda memiliki password
$dbname = "db_cutikpu"; // PASTIKAN NAMA DATABASE INI SUDAH ADA

// Inisialisasi koneksi
$conn = @new mysqli($servername, $username, $password, $dbname); 

$db_error = false;
$db_error_message = '';
$riwayat_cuti = [];

// Fungsi pembantu untuk memformat tanggal
function formatDate($date_string) {
    if (empty($date_string) || $date_string === '0000-00-00' || $date_string === 'NULL') {
        return '-';
    }
    return date('d-m-Y', strtotime($date_string));
}

// Periksa koneksi
if ($conn->connect_error) {
    $db_error = true;
    $db_error_message = $conn->connect_error;
} else {
    // Query SQL untuk mengambil riwayat cuti (SEMUA STATUS)
    // Di-JOIN dengan tabel pegawai untuk mendapatkan nama dan jabatan/satuan kerja
    $sql_riwayat = "
        SELECT 
            pc.id_cuti,
            p.nama,
            p.jabatan AS satuan_kerja,
            pc.jenis_cuti,
            pc.alasan_cuti,
            pc.tanggal_mulai,
            pc.tanggal_selesai,
            pc.lama_cuti_hari,       -- KOLOM LAMA CUTI
            pc.tgl_pengajuan,        -- ASUMSI KOLOM: Tanggal Pengajuan Permohonan
            pc.no_surat_cuti,        -- ASUMSI KOLOM: Nomor Surat Keterangan Izin Cuti
            pc.tgl_surat_cuti,       -- ASUMSI KOLOM: Tanggal Surat Keterangan Izin Cuti
            pc.status_final
        FROM
            pengajuan_cuti pc
        JOIN
            pegawai p ON pc.nip = p.nip
        ORDER BY
            pc.tanggal_pengajuan DESC
    ";

    $result = $conn->query($sql_riwayat);

    if ($result) {
        while($row = $result->fetch_assoc()) {
            $riwayat_cuti[] = $row;
        }
    } else {
         $db_error = true;
         $db_error_message = "Error pada query SQL. Cek nama kolom di tabel `pengajuan_cuti`! Error: " . $conn->error;
    }

    $conn->close();
}
// ---------------------------------------------------------------------------------
// END: LOGIKA DATABASE
// ---------------------------------------------------------------------------------
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="apple-touch-icon" sizes="76x76" href="../assets/img/apple-icon.png">
  <link rel="icon" type="image/png" href="../assets/img/favicon.png">
  <title>
    CutiKPU - Riwayat Pengajuan Cuti
  </title>
  <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,900" />
  <link href="../assets/css/nucleo-icons.css" rel="stylesheet" />
  <link href="../assets/css/nucleo-svg.css" rel="stylesheet" />
  <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
  <link id="pagestyle" href="../assets/css/material-dashboard.css?v=3.2.0" rel="stylesheet" />

  <style>
    /* Style untuk tabel agar lebih ringkas dan bisa di-scroll horizontal */
    .table-responsive-custom {
        overflow-x: auto;
        max-width: 100%;
    }
    .table-riwayat th, .table-riwayat td {
        white-space: nowrap; 
        padding: 8px 10px;
        font-size: 0.75rem; 
        vertical-align: middle;
    }
    .table-riwayat thead th {
        background-color: #f8f9fa;
        text-align: center;
        font-weight: 700;
        text-transform: uppercase;
    }
    .text-data-left {
        text-align: left !important;
    }
  </style>
</head>

<body class="g-sidenav-show  bg-gray-100">
  <aside class="sidenav navbar navbar-vertical navbar-expand-xs border-radius-lg fixed-start ms-2  bg-white my-2" id="sidenav-main">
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
          <a class="nav-link text-dark" href="../pages/dashboard.php">
            <i class="material-symbols-rounded opacity-5">dashboard</i>
            <span class="nav-link-text ms-1">Dashboard</span>
          </a>
        </li>
         <li class="nav-item">
          <a class="nav-link text-dark" href="../pages/data-pegawai.php">
            <i class="material-symbols-rounded opacity-5">event_note</i>
            <span class="nav-link-text ms-1">Data Pegawai</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-dark" href="../pages/pengajuan-cuti.php">
            <i class="material-symbols-rounded opacity-5">event_note</i>
            <span class="nav-link-text ms-1">Pengajuan Cuti</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="bg-gradient-kpu shadow-dark- text-white" href="../pages/riwayat-cuti.php">
            <i class="material-symbols-rounded opacity-5">history</i>
            <span class="nav-link-text ms-1">Riwayat Cuti</span>
          </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-dark" href="../pages/sisa-cuti.php">
                <i class="material-symbols-rounded opacity-5">calendar_month</i>
                <span class="nav-link-text ms-1">Sisa Cuti</span>
            </a>
        </li>
        <li class="nav-item mt-3">
            <h6 class="ps-4 ms-2 text-uppercase text-xs text-dark font-weight-bolder opacity-8">Rekap Data</h6>
        </li>
        <li class="nav-item">
            <a class="nav-link text-dark" href="../pages/detail-rekap-cuti.php">
                <i class="material-symbols-rounded opacity-5">view_list</i>
                <span class="nav-link-text ms-1">Rekap Detail Cuti</span>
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
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Riwayat Cuti</li>
          </ol>
          <h6 class="font-weight-bolder mb-0">Riwayat Pengajuan Cuti Pegawai</h6>
        </nav>
      </div>
    </nav>
    <div class="container-fluid py-4">

      <?php if ($db_error): ?>
      <div class="alert alert-danger mx-4" role="alert">
          <strong>Koneksi Gagal/Error Query!</strong> Pastikan server MySQL berjalan dan tabel `pegawai` serta `pengajuan_cuti` sudah ada. **Pesan Error dari Database:** <?php echo htmlspecialchars($db_error_message); ?>
      </div>
      <?php endif; ?>

      <div class="row">
        <div class="col-12">
          <div class="card my-4">
            <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
              <!-- <div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3">
                <h6 class="text-white text-capitalize ps-3">Daftar Riwayat Cuti</h6>
              </div> -->
            </div>
            <div class="card-body px-0 pb-2">
              <div class="table-responsive p-0 table-responsive-custom">
                <table class="table align-items-center mb-0 table-riwayat">
                  <thead>
                    <tr>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-data-left" style="width: 20%;">Pegawai & Unit Kerja</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Jenis Cuti & alasan_cuti</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Tgl. Mulai - Selesai</th>
                      
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Lama Cuti (Hari)</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Tgl. Pengajuan</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Nomor Surat Cuti</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Tgl. Surat Cuti</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Status Akhir</th>
                      <th class="text-secondary opacity-7"></th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (!$db_error && !empty($riwayat_cuti)): ?>
                        <?php foreach ($riwayat_cuti as $data): ?>
                        <tr>
                            <td class="text-data-left">
                                <h6 class="mb-0 text-sm"><?= htmlspecialchars($data['nama']) ?></h6>
                                <p class="text-xs text-secondary mb-0"><?= htmlspecialchars($data['satuan_kerja']) ?></p>
                            </td>
                            <td>
                                <p class="text-xs font-weight-bold mb-0"><?= htmlspecialchars($data['jenis_cuti']) ?></p>
                                <p class="text-xs text-secondary mb-0" style="max-width: 250px;"><?= htmlspecialchars($data['alasan_cuti']) ?></p>
                            </td>
                            <td>
                                <p class="text-xs font-weight-bold mb-0"><?= formatDate($data['tanggal_mulai']) ?> s/d <?= formatDate($data['tanggal_selesai']) ?></p>
                            </td>

                            <td>
                                <span class="badge badge-sm bg-gradient-primary"><?= $data['lama_cuti_hari'] ?> hari</span>
                            </td>
                            <td>
                                <span class="text-xs text-secondary"><?= formatDate($data['tgl_pengajuan'] ?? '') ?></span>
                            </td>
                            <td>
                                <p class="text-xs font-weight-bold mb-0"><?= htmlspecialchars($data['no_surat_cuti'] ?? '-') ?></p>
                            </td>
                            <td>
                                <span class="text-xs text-secondary"><?= formatDate($data['tgl_surat_cuti'] ?? '') ?></span>
                            </td>
                            <td>
                                <?php
                                $status = htmlspecialchars($data['status_final']);
                                $badge_class = 'bg-gradient-secondary';
                                if ($status == 'Disetujui' || $status == 'Selesai') {
                                    $badge_class = 'bg-gradient-success';
                                } elseif ($status == 'Ditolak') {
                                    $badge_class = 'bg-gradient-danger';
                                } elseif ($status == 'Menunggu Persetujuan') {
                                    $badge_class = 'bg-gradient-warning';
                                }
                                ?>
                                <span class="badge badge-sm <?= $badge_class ?>"><?= $status ?></span>
                            </td>
                            <td class="align-middle">
                                <a href="javascript:;" class="text-secondary font-weight-bold text-xs" data-toggle="tooltip" data-original-title="Edit user">
                                    Detail
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php elseif (!$db_error): ?>
                        <tr>
                            <td colspan="9" class="text-center text-secondary">Tidak ada riwayat cuti yang ditemukan.</td>
                        </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
      
      <footer class="footer py-4">
        <div class="container-fluid">
          <div class="row align-items-center justify-content-lg-between">
            <div class="col-lg-6 mb-lg-0 mb-4">
              <div class="copyright text-center text-sm text-muted text-lg-start">
                © <script>
                  document.write(new Date().getFullYear())
                </script>, Aplikasi CutiKPU.
              </div>
            </div>
            <div class="col-lg-6">
              <ul class="nav nav-footer justify-content-center justify-content-lg-end">
                <li class="nav-item">
                  <a href="javascript:void(0);" class="nav-link text-muted" target="_blank">Bantuan</a>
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