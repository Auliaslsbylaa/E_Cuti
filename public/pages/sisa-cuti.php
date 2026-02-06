<?php
// =================================================================================
// BLOK PHP UNTUK KONEKSI DATABASE DAN PENGHITUNGAN SISA CUTI TAHUNAN
// =================================================================================
$is_operator = true; 

// --- KONFIGURASI PERHITUNGAN CUTI ---
$CURRENT_YEAR = date('Y'); 
$KUOTA_TAHUNAN = 12; 
$BATAS_BAWAAN = 6;  
$TAHUN_T1 = $CURRENT_YEAR - 1; 
$TAHUN_T2 = $CURRENT_YEAR - 2; 

// ---------------------------------------------------------------------------------
// START: KONFIGURASI DATABASE
// ---------------------------------------------------------------------------------
$servername = "localhost";
$username = "root";     
$password = "";         
$dbname = "db_cutikpu"; 

$conn = @new mysqli($servername, $username, $password, $dbname); 
$db_error = false;
$data_sisa_cuti = []; 

if ($conn->connect_error) {
    $db_error = true;
    $db_error_message = "Koneksi Gagal: " . $conn->connect_error;
}

if (!$db_error) {
    $sql_pegawai = "SELECT nip, nama_pegawai AS nama FROM pegawai ORDER BY nama_pegawai ASC"; 
    $result_pegawai = @$conn->query($sql_pegawai);

    if ($result_pegawai && $result_pegawai->num_rows > 0) {
        $daftar_pegawai = [];
        while ($row = $result_pegawai->fetch_assoc()) {
            $daftar_pegawai[$row['nip']] = [
                'nama' => $row['nama'], 'nip' => $row['nip'],
                'cuti_terpakai_t' => 0, 'hak_t_total' => $KUOTA_TAHUNAN, 
                'sisa_final' => $KUOTA_TAHUNAN, 'carry_t1' => 0, 'carry_t2' => 0
            ];
        }

        $sql_cuti_terpakai = "SELECT nip, YEAR(tanggal_mulai) as tahun, SUM(lama_cuti_hari) as total_terpakai
            FROM pengajuan_cuti WHERE status = 'Disetujui' AND jenis_cuti = 'Cuti Tahunan' AND YEAR(tanggal_mulai) IN (?, ?, ?)
            GROUP BY nip, tahun";

        if ($stmt = $conn->prepare($sql_cuti_terpakai)) {
            $stmt->bind_param("iii", $CURRENT_YEAR, $TAHUN_T1, $TAHUN_T2);
            $stmt->execute();
            $result_cuti = $stmt->get_result();
            $cuti_usage = [];
            while ($row = $result_cuti->fetch_assoc()) {
                $cuti_usage[$row['nip']][$row['tahun']] = (int)$row['total_terpakai'];
            }
            $stmt->close();
        }

        foreach ($daftar_pegawai as $nip => $data) {
            $used_t = $cuti_usage[$nip][$CURRENT_YEAR] ?? 0;
            $used_t1 = $cuti_usage[$nip][$TAHUN_T1] ?? 0;
            $used_t2 = $cuti_usage[$nip][$TAHUN_T2] ?? 0;

            $carry_from_t2 = min($BATAS_BAWAAN, max(0, $KUOTA_TAHUNAN - $used_t2));
            $carry_from_t1 = min($BATAS_BAWAAN, max(0, $KUOTA_TAHUNAN - $used_t1));

            $daftar_pegawai[$nip]['cuti_terpakai_t'] = $used_t;
            $daftar_pegawai[$nip]['hak_t_total'] = $KUOTA_TAHUNAN + $carry_from_t1 + $carry_from_t2;
            $daftar_pegawai[$nip]['sisa_final'] = max(0, ($KUOTA_TAHUNAN + $carry_from_t1 + $carry_from_t2) - $used_t);
            $daftar_pegawai[$nip]['carry_t1'] = $carry_from_t1;
            $daftar_pegawai[$nip]['carry_t2'] = $carry_from_t2;
        }
        $data_sisa_cuti = array_values($daftar_pegawai); 
    }
    @$conn->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>CutiKPU | Rekapitulasi Sisa Cuti</title>
  <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,900" />
  <link id="pagestyle" href="../assets/css/material-dashboard.css?v=3.2.0" rel="stylesheet" />
  <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
  <style>
    :root{ --kpu-red:#C70000; }
    .bg-gradient-kpu { background: linear-gradient(195deg, var(--kpu-red) 0%, #a80000 100%) !important; }
    .info-card { border-left: 5px solid var(--kpu-red); border-radius: 12px; transition: 0.3s; }
    .info-card:hover { transform: translateY(-5px); }
    .text-kpu { color: var(--kpu-red); font-weight: bold; }
    .nav-link.active { background-image: linear-gradient(195deg, var(--kpu-red) 0%, #a80000 100%) !important; }
    .table-hover tbody tr:hover { background-color: #f8f9fa; }
  </style>
</head>

<body class="g-sidenav-show bg-gray-100">
  <aside class="sidenav navbar navbar-vertical navbar-expand-xs border-radius-lg fixed-start ms-2 bg-white my-2" id="sidenav-main">
    <div class="sidenav-header">
      <a class="navbar-brand px-4 py-3 m-0" href="javascript:void(0);">
        <img src="../assets/img/LogoKPU.png" class="navbar-brand-img" alt="main_logo">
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
          <a class="nav-link text-dark" href="../pages/arsip-cuti.php">
            <i class="material-symbols-rounded opacity-5">folder_open</i>
            <span class="nav-link-text ms-1">Arsip Cuti</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link active text-white bg-gradient-kpu" href="sisa-cuti.php">
            <i class="material-symbols-rounded opacity-5">pending_actions</i>
            <span class="nav-link-text ms-1">Sisa Cuti</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-dark" href="data-pegawai.php">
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

  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
    <div class="container-fluid py-4">
      
      <div class="row mb-4">
        <div class="col-lg-8">
          <div class="card info-card shadow-sm border-0 h-100">
            <div class="card-body p-4">
              <h5 class="font-weight-bolder text-dark mb-1">Ketentuan Cuti Tahunan</h5>
              <p class="text-xs text-secondary mb-3">Keputusan Sekjen KPU No. 102 Tahun 2022</p>
              <div class="row">
                <div class="col-md-4 border-end">
                  <h6 class="text-xs font-weight-bold text-uppercase text-kpu">Hak Dasar</h6>
                  <p class="text-sm mb-0">12 Hari / Tahun</p>
                </div>
                <div class="col-md-4 border-end">
                  <h6 class="text-xs font-weight-bold text-uppercase text-kpu">Max Carry Over</h6>
                  <p class="text-sm mb-0">6 Hari per Tahun</p>
                </div>
                <div class="col-md-4">
                  <h6 class="text-xs font-weight-bold text-uppercase text-kpu">Max Akumulasi</h6>
                  <p class="text-sm mb-0">24 Hari Kerja</p>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-4">
            <div class="card bg-gradient-kpu shadow-primary h-100">
                <div class="card-body p-4">
                    <h6 class="text-white opacity-8 mb-0">Total Pegawai</h6>
                    <h2 class="text-white font-weight-bolder mb-0"><?php echo count($data_sisa_cuti); ?></h2>
                    <p class="text-white text-xs mt-2"><i class="fa fa-calendar me-1"></i> Periode Tahun <?php echo $CURRENT_YEAR; ?></p>
                </div>
            </div>
        </div>
      </div>

      <div class="row">
        <div class="col-12">
          <div class="card my-4">
            <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
              <div class="bg-gradient-kpu shadow-primary border-radius-lg pt-3 pb-2 d-flex justify-content-between align-items-center px-4">
                <h6 class="text-white text-capitalize ps-2 mb-0">Data Sisa Cuti Tahun <?php echo $CURRENT_YEAR; ?></h6>
                <div class="bg-white border-radius-lg d-flex align-items-center px-2 py-1" style="width: 300px;">
                  <i class="fas fa-search text-dark opacity-5 ms-2"></i>
                  <input type="text" id="searchInput" class="form-control border-0 text-xs" placeholder="Cari Nama atau NIP...">
                </div>
              </div>
            </div>
            <div class="card-body px-0 pb-2">
              <div class="table-responsive p-0">
                <table class="table align-items-center mb-0 table-hover" id="tableCuti">
                  <thead>
                    <tr>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-4">Pegawai</th>
                      <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Sisa <?php echo $TAHUN_T2; ?></th>
                      <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Sisa <?php echo $TAHUN_T1; ?></th>
                      <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Hak <?php echo $CURRENT_YEAR; ?></th>
                      <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Terpakai</th>
                      <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Sisa Final</th>
                      <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if(!empty($data_sisa_cuti)): ?>
                        <?php foreach ($data_sisa_cuti as $data): ?>
                        <tr>
                          <td class="ps-4">
                            <div class="d-flex flex-column">
                              <h6 class="mb-0 text-sm"><?php echo htmlspecialchars($data['nama']); ?></h6>
                              <p class="text-xs text-secondary mb-0"><?php echo htmlspecialchars($data['nip']); ?></p>
                            </div>
                          </td>
                          <td class="text-center text-xs font-weight-bold text-info"><?php echo $data['carry_t2']; ?></td>
                          <td class="text-center text-xs font-weight-bold text-info"><?php echo $data['carry_t1']; ?></td>
                          <td class="text-center text-xs font-weight-bold text-dark"><?php echo $KUOTA_TAHUNAN; ?></td>
                          <td class="text-center text-xs font-weight-bold text-danger"><?php echo $data['cuti_terpakai_t']; ?></td>
                          <td class="text-center">
                            <span class="badge badge-sm bg-gradient-<?php echo ($data['sisa_final'] > 3) ? 'success' : 'warning'; ?>">
                              <?php echo $data['sisa_final']; ?> Hari
                            </span>
                          </td>
                          <td class="text-center">
                            <a href="riwayat-cuti.php?nama=<?php echo urlencode($data['nip']); ?>" class="btn btn-link text-secondary mb-0 p-0">
                              <span class="material-symbols-rounded text-sm">history</span> Riwayat
                            </a>
                          </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center p-4 text-xs">Data tidak ditemukan atau koneksi bermasalah.</td></tr>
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

  

  <script>
    // Fitur Pencarian Real-time
    document.getElementById('searchInput').addEventListener('keyup', function() {
      const filter = this.value.toUpperCase();
      const rows = document.querySelector("#tableCuti tbody").rows;
      for (let i = 0; i < rows.length; i++) {
        const text = rows[i].textContent.toUpperCase();
        rows[i].style.display = text.includes(filter) ? "" : "none";
      }
    });
  </script>
  <script src="../assets/js/core/bootstrap.min.js"></script>
  <script src="../assets/js/material-dashboard.min.js?v=3.2.0"></script>
</body>
</html>