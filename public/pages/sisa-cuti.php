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
  <link rel="icon" type="image/png" href="../assets/img/favicon.png">
  <title>CutiKPU | Rekapitulasi Sisa Cuti</title>
  <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,900" />
  <link id="pagestyle" href="../assets/css/material-dashboard.css?v=3.2.0" rel="stylesheet" />
  <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
  <style>
    :root{ --kpu-red:#C70000; }
    .bg-gradient-kpu { background: linear-gradient(195deg, var(--kpu-red) 0%, #a80000 100%) !important; }
    .info-card { border-left: 5px solid var(--kpu-red); border-radius: 12px; }
    .text-kpu { color: var(--kpu-red); font-weight: bold; }
    .nav-link.active { background-image: linear-gradient(195deg, var(--kpu-red) 0%, #a80000 100%) !important; }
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
      </ul>
    </div>
  </aside>

  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
    <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" data-scroll="true">
      <div class="container-fluid py-1 px-3">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb bg-transparent mb-0 pb-0 pt-1 px-0">
            <li class="breadcrumb-item text-sm"><a class="opacity-5 text-dark" href="javascript:;">Pages</a></li>
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Sisa Cuti</li>
          </ol>
          <h6 class="font-weight-bolder mb-0">Rekapitulasi Sisa Cuti Tahunan</h6>
        </nav>
      </div>
    </nav>

    <div class="container-fluid py-4">
      <div class="row mb-4">
        <div class="col-12">
          <div class="card info-card shadow-sm border-0">
            <div class="card-body p-4">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                  <h5 class="font-weight-bolder text-dark mb-1">Ketentuan Cuti Tahunan</h5>
                  <p class="text-xs text-secondary mb-0">Keputusan Sekjen KPU No. 102 Tahun 2022</p>
                </div>
                <button class="btn btn-sm bg-gradient-kpu text-white" type="button" data-bs-toggle="collapse" data-bs-target="#collapseInfo">
                  Detail Aturan
                </button>
              </div>
              <div class="collapse show" id="collapseInfo">
                <div class="row text-dark">
                  <div class="col-md-4 border-end">
                    <h6 class="text-sm font-weight-bold text-kpu">Hak Dasar</h6>
                    <p class="text-xs mb-1">PNS/CPNS &ge; 1 thn: 12 hari kerja.</p>
                    <p class="text-xs">Min. pengajuan: 1 hari kerja.</p>
                  </div>
                  <div class="col-md-4 border-end">
                    <h6 class="text-sm font-weight-bold text-kpu">Akumulasi Sisa</h6>
                    <p class="text-xs mb-1">Sisa T-1: Maks 6 hari bawaan.</p>
                    <p class="text-xs">Total Hak Maks: 24 hari kerja.</p>
                  </div>
                  <div class="col-md-4">
                    <h6 class="text-sm font-weight-bold text-kpu">Lainnya</h6>
                    <p class="text-xs mb-1">Daerah Sulit: +12 hari kalender.</p>
                    <p class="text-xs">Penangguhan dinas: Maks ditunda 1 thn.</p>
                  </div>
                </div>
              </div>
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
                <div class="bg-white border-radius-lg d-flex align-items-center px-2 py-1" style="width: 250px;">
                  <i class="fas fa-search text-dark opacity-5 ms-2"></i>
                  <input type="text" id="searchInput" class="form-control border-0 text-xs" placeholder="Cari Nama / NIP...">
                </div>
              </div>
            </div>
            <div class="card-body px-0 pb-2">
              <div class="table-responsive p-0">
                <table class="table align-items-center mb-0" id="tableCuti">
                  <thead>
                    <tr>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-4">Pegawai</th>
                      <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Carry T-2</th>
                      <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Carry T-1</th>
                      <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Total Hak</th>
                      <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Sisa Final</th>
                      <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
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
                      <td class="text-center text-sm font-weight-bold"><?php echo $data['hak_t_total']; ?></td>
                      <td class="text-center">
                        <span class="badge badge-sm bg-gradient-<?php echo ($data['sisa_final'] > 5) ? 'success' : 'danger'; ?>">
                          <?php echo $data['sisa_final']; ?> Hari
                        </span>
                      </td>
                      <td class="text-center">
                        <a href="riwayat-cuti.php?nip=<?php echo $data['nip']; ?>" class="btn btn-link text-secondary mb-0">
                          <i class="fa fa-eye text-xs"></i> Riwayat
                        </a>
                      </td>
                    </tr>
                    <?php endforeach; ?>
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
    // Script Fitur Pencarian (Search Cuti)
    document.getElementById('searchInput').addEventListener('keyup', function() {
      let filter = this.value.toUpperCase();
      let rows = document.querySelector("#tableCuti tbody").rows;
      for (let i = 0; i < rows.length; i++) {
        let nameCol = rows[i].cells[0].textContent.toUpperCase();
        rows[i].style.display = (nameCol.indexOf(filter) > -1) ? "" : "none";
      }
    });
  </script>
  <script src="../assets/js/core/popper.min.js"></script>
  <script src="../assets/js/core/bootstrap.min.js"></script>
  <script src="../assets/js/material-dashboard.min.js?v=3.2.0"></script>
</body>
</html>