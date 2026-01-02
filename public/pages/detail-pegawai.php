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
$data_pegawai = [];
$list_unit_kerja = []; // Untuk dropdown filter

// Ambil parameter dari URL
$search_query = $_GET['search'] ?? '';
$filter_unit = $_GET['unit'] ?? '';

// Inisialisasi koneksi
$conn = @new mysqli($servername, $username, $password, $dbname);

// Periksa koneksi
if ($conn->connect_error) {
    $db_error = true;
    $db_error_message = "Koneksi Gagal: Pastikan server MySQL berjalan. Error: " . $conn->connect_error;
}

if (!$db_error) {
    // 1. Ambil Daftar Unit Kerja untuk Filter (Hanya mengakses tabel 'pegawai')
    $sql_unit = "SELECT DISTINCT unit_kerja FROM pegawai ORDER BY unit_kerja ASC";
    $result_unit = $conn->query($sql_unit);
    if ($result_unit) {
        while ($row = $result_unit->fetch_assoc()) {
            $list_unit_kerja[] = $row['unit_kerja'];
        }
        $result_unit->free();
    }

    // 2. Query Utama untuk Data Pegawai (Termasuk Filter & Search)
    // PERBAIKAN KRITIS: Hanya mengambil kolom yang ADA di tabel 'pegawai' [nip, nama_pegawai, jabatan, unit_kerja]
    // Kolom 'alamat', 'email', 'telepon_cuti' TIDAK ADA di tabel 'pegawai' Anda.
    $sql = "SELECT nip, nama_pegawai AS nama, jabatan, unit_kerja FROM pegawai WHERE 1=1";
    
    $params = [];

    // Tambahkan kondisi filter unit kerja
    if (!empty($filter_unit)) {
        $sql .= " AND unit_kerja = ?";
        $params[] = $filter_unit;
    }

    // Tambahkan kondisi pencarian (search)
    if (!empty($search_query)) {
        $search_term = "%" . $search_query . "%";
        $sql .= " AND (nip LIKE ? OR nama_pegawai LIKE ?)";
        $params[] = $search_term;
        $params[] = $search_term;
    }

    $sql .= " ORDER BY nama ASC";

    // Menggunakan Prepared Statement (Baris 66)
    if ($stmt = $conn->prepare($sql)) {

        $types = '';
        foreach ($params as $p) {
            $types .= 's';
        }

        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }

        if ($stmt->execute()) {
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    // Menambahkan placeholder NULL untuk kolom yang hilang di DB
                    $row['telepon_cuti'] = NULL;
                    $row['alamat'] = NULL;
                    $row['email'] = NULL;
                    $data_pegawai[] = $row;
                }
            }
            $result->free();
        } else {
            $db_error = true;
            $db_error_message = "Query Gagal: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $db_error = true;
        $db_error_message = "Prepared Statement Gagal: " . $conn->error;
    }

    // Koneksi ditutup di akhir skrip
}

// untuk highlight active - ambil file name
$current_file = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CutiKPU | Data Pegawai</title>

  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
  <link href="../assets/css/nucleo-icons.css" rel="stylesheet" />
  <link href="../assets/css/nucleo-svg.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />

  <link href="../assets/css/material-dashboard.css?v=3.2.0" rel="stylesheet" />

  <style>
    /* ===== KPU Style Guide Adaptation ===== */
    :root{
      --kpu-red:#C70000;
      --muted:#6c757d;
      --card-border:#e9e9e9;
      --bg:#f7f8fa;
    }
    body { font-family: 'Inter', system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial; background: var(--bg); color:#263238; margin:0; padding:0; }

    /* Topbar */
    .topbar { background:#ffff; border-bottom:4px solid var(--kpu-red); padding:18px 24px; margin-bottom: 12px; position:relative; z-index:2; }
    .topbar .brand { display:flex; align-items:center; gap:12px; }
    .topbar .brand img { height:44px; width:auto; }
    .topbar h1 { font-size:1.05rem; margin:0; font-weight:600; color:#111; }
    .topbar p { margin:0; font-size:.85rem; color:var(--muted); }

    /* Layout */
    .app-wrapper { display:flex; gap:20px; align-items:flex-start; padding:0 20px 40px 20px; margin: 0 auto; }
    .main-area { flex:1; min-width:0; }

    /* Sidebar */
    .sidebar {
      background:#fff;
      color:#263238;
      width:250px;
      border-radius:8px;
      padding:18px;
      height:calc(100vh - 60px);
      position:sticky;
      top:12px;
      border: 1px solid var(--card-border);
      display:flex;
      flex-direction:column;
      justify-content:space-between;
    }
    .sidebar .brand-sidebar { display:flex; align-items:center; gap:10px; margin-bottom:14px; }
    .sidebar .brand-sidebar img { height:34px; }
    .sidebar .nav { list-style:none; padding:0; margin:0; }
    .sidebar .nav .nav-item { margin-bottom:8px; }
    .sidebar .nav-link { display:flex; align-items:center; gap:12px; color:#263238; text-decoration:none; padding:10px 12px; border-radius:6px; }
    .sidebar .nav-link:hover { background:#f1f5f9; color:#1f2937; }
    .sidebar .nav-link.active { background:#e2e8f0; font-weight:600; color:#1f2937; }

    /* LOGOUT BUTTON CONTAINER */
    .sidebar .logout-container { margin-top: auto; padding-top: 10px; border-top: 1px solid #f1f1f1; }
    .logout-btn { background:var(--kpu-red); color:#fff; border:none; padding:.55rem .8rem; border-radius:4px; font-weight:600; font-size:.9rem; width:100%; display:block; text-align:center; text-decoration:none; }

    /* Card */
    .card { border:1px solid var(--card-border); border-radius:6px; background:#fff; }
    .card-header.kpu { border-bottom: 1px solid var(--card-border); padding:12px 20px; background:transparent; display:flex; justify-content:space-between; align-items:center; }
    .card-body { padding:16px 20px; }

    /* Filter area */
    .filter-actions-row { display:flex; justify-content:space-between; align-items:end; margin-bottom: 15px; }
    .filter-inputs { display:flex; gap:10px; flex-grow:1; align-items:end; }
    .input-group-filter { display:flex; flex-direction:column; }
    .input-group-filter label { color:var(--muted); font-size:0.9rem; margin-bottom: 4px; }
    .input-group-filter input, .input-group-filter select { max-width:250px; }

    .btn-kpu { background:var(--kpu-red); color:#fff; border:none; padding:.55rem .8rem; border-radius:4px; font-weight:600; font-size:.9rem; }
    .btn-outline-kpu { background:transparent; color:var(--kpu-red); border:1px solid var(--kpu-red); padding:.5rem .75rem; border-radius:4px; }

    /* Form & Input adjustments */
    .form-control-sm { padding:.375rem .5rem; font-size:.88rem; border:1px solid var(--card-border); border-radius:4px; background:#fff; }
    .muted { color:var(--muted); font-size:0.9rem; margin-bottom: 4px; display: block; }

    /* Table */
    .table thead th { background:transparent; border-bottom:1px solid var(--card-border); font-size:.78rem; color:var(--muted); font-weight:700; text-transform:uppercase; letter-spacing:0.1px; }
    .table tbody td { vertical-align:middle; font-size:.92rem; border-bottom:1px solid #f1f1f1; padding:.75rem; color:#333; }

    /* Action Links */
    .action-group .btn-sm { padding: .3rem .5rem; font-size: 0.8rem; margin-right: 4px; }

    .action-link.detail { background:#eef7fb; color:#055160; border:1px solid #d1eef4; }
    .action-link.edit { background:#fff8e1; color:#7a5200; border:1px solid #f3e0b5; }
    .action-link.delete { background:#fdecea; color:#7f1d1d; border:1px solid #f5c6cb; }

    .center { text-align:center; }

    /* responsive adjustments */
    @media (max-width: 991px) {
      .sidebar { display:none; }
      .app-wrapper { padding:0 12px; }
      .filter-inputs { flex-direction:column; align-items:stretch; }
      .input-group-filter input, .input-group-filter select { max-width:100%; }
    }
  </style>
</head>

<body>
  <div class="topbar">
    <div class="container-fluid d-flex justify-content-between align-items-center">
      <div class="brand">
        <img src="../assets/img/LogoKPU.png" alt="Logo KPU">
        <div>
          <h1>Sistem Informasi Cuti - KPU</h1>
          <p style="margin:0;color:var(--muted);font-size:.9rem;">Data Pegawai & Pengelolaan Cuti</p>
        </div>
      </div>
      <div style="text-align:right;">
        <a href="../pages/profile.php" style="color:#333; text-decoration:none;"><i class="fa fa-user-circle"></i> Profil</a>
      </div>
    </div>
  </div>

  <div class="app-wrapper container-fluid" role="main">
    <aside class="sidebar" role="navigation" aria-label="Sidebar menu">
      <div>
        <div class="brand-sidebar mb-3">
          <img src="../assets/img/LogoKPU.png" alt="Logo">
          <span style="font-weight:700;">e-CUTI KPU</span>
        </div>

        <ul class="nav">
          <li class="nav-item">
            <a class="nav-link <?php echo $current_file === 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php"><span class="icon"><i class="fa fa-home"></i></span> <span class="label">Dashboard</span></a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo $current_file === 'data-pegawai.php' ? 'active' : ''; ?>" href="data-pegawai.php"><span class="icon"><i class="fa fa-users"></i></span> <span class="label">Data Pegawai</span></a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo $current_file === 'pengajuan-cuti.php' ? 'active' : ''; ?>" href="pengajuan-cuti.php"><span class="icon"><i class="fa fa-edit"></i></span> <span class="label">Pengajuan Cuti</span></a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo $current_file === 'riwayat-cuti.php' ? 'active' : ''; ?>" href="riwayat-cuti.php"><span class="icon"><i class="fa fa-clock"></i></span> <span class="label">Riwayat Cuti</span></a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo $current_file === 'sisa-cuti.php' ? 'active' : ''; ?>" href="sisa-cuti.php"><span class="icon"><i class="fa fa-percent"></i></span> <span class="label">Sisa Cuti</span></a>
          </li>
        </ul>
      </div>

      <div class="logout-container">
        <a href="logout.php" class="logout-btn"><i class="fa fa-sign-out"></i> <span class="label">Logout</span></a>
      </div>
    </aside>

    <section class="main-area">
      <div class="card" style="margin-bottom:12px;">
        <div class="card-body">
          <h3 class="card-title">Daftar Pegawai Aktif</h3>
          <p class="card-sub">Manajemen data pegawai untuk kebutuhan administrasi cuti</p>
        </div>
      </div>

      <?php if ($db_error): ?>
        <div class="alert alert-danger" role="alert" style="margin-bottom:12px;">
          <strong>Gagal koneksi / query:</strong>
          Detail: <?php echo htmlspecialchars($db_error_message); ?>
        </div>
      <?php endif; ?>

      <div class="card" style="margin-bottom:12px;">
        <div class="card-body">
          <div class="filter-actions-row">
            <div>
              <a href="tambah-pegawai.php" class="btn-kpu btn-sm">
                <i class="fa fa-user-plus" style="margin-right:4px;"></i> Tambah Pegawai
              </a>
            </div>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="GET" class="filter-inputs">
                <div class="input-group-filter">
                    <label for="filterUnit">Unit Kerja</label>
                    <select id="filterUnit" name="unit" class="form-control form-control-sm">
                        <option value="" <?php echo empty($filter_unit) ? 'selected' : ''; ?>>-- Semua Unit --</option>
                        <?php foreach ($list_unit_kerja as $unit): ?>
                            <option value="<?php echo htmlspecialchars($unit); ?>" <?php echo ($filter_unit == $unit) ? 'selected' : ''; ?>><?php echo htmlspecialchars($unit); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($search_query)): ?>
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
                    <?php endif; ?>
                </div>

                <div class="input-group-filter">
                    <label for="search">Cari NIP / Nama</label>
                    <input id="search" name="search" type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($search_query); ?>" placeholder="Ketik NIP atau nama...">
                </div>

                <div class="d-flex" style="gap:5px;">
                    <button type="submit" class="btn btn-outline-kpu btn-sm">
                        <i class="fa fa-search"></i> Cari
                    </button>
                    <a href="data-pegawai.php" class="btn btn-outline-secondary btn-sm">
                        Reset
                    </a>
                </div>
            </form>
          </div>
          </div>
      </div>

      <?php if (!empty($filter_unit) || !empty($search_query)): ?>
        <div class="note" style="margin-bottom:10px; font-size:0.9rem; color:var(--muted);">
          Menampilkan hasil
          <?php if (!empty($filter_unit)): ?> Filter Unit: <strong><?php echo htmlspecialchars($filter_unit); ?></strong> <?php endif; ?>
          <?php if (!empty($filter_unit) && !empty($search_query)): ?> dan <?php endif; ?>
          <?php if (!empty($search_query)): ?> Pencarian: <strong><?php echo htmlspecialchars($search_query); ?></strong> <?php endif; ?>
        </div>
      <?php endif; ?>

      <div class="card">
        <div style="overflow-x:auto;">
          <table class="table" role="table" aria-label="Tabel Data Pegawai">
            <thead>
              <tr>
                <th style="width:15%;">NIP</th>
                <th>Nama Pegawai & Jabatan</th>
                <th style="width:25%;">Unit Kerja</th>
                <th class="center" style="width:20%;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($data_pegawai)): ?>
                <tr>
                  <td colspan="4" class="center text-muted" style="padding:40px 12px;">
                    <?php if (!empty($search_query) || !empty($filter_unit)): ?>
                      Tidak ada data pegawai yang cocok dengan kriteria yang dicari.
                    <?php else: ?>
                      Tidak ada data pegawai yang ditemukan.
                    <?php endif; ?>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($data_pegawai as $pegawai): ?>
                  <tr>
                    <td>
                      <div style="font-weight:600; font-size:.9rem;"><?php echo htmlspecialchars($pegawai['nip']); ?></div>
                    </td>
                    <td>
                      <div style="display:flex; flex-direction:column;">
                        <div style="font-weight:700; color:#111;"><?php echo htmlspecialchars($pegawai['nama']); ?></div>
                        <div class="text-muted" style="font-size:.85rem;"><?php echo htmlspecialchars($pegawai['jabatan']); ?></div>
                      </div>
                    </td>
                    <td>
                      <div class="text-muted" style="font-size:.9rem;"><?php echo htmlspecialchars($pegawai['unit_kerja']); ?></div>
                    </td>
                    <td class="center action-group">
                      <button class="btn btn-sm action-link detail btn-detail-pegawai"
                              data-bs-toggle="modal"
                              data-bs-target="#detailPegawaiModal"
                              data-nip="<?php echo htmlspecialchars($pegawai['nip']); ?>"
                              data-nama="<?php echo htmlspecialchars($pegawai['nama']); ?>"
                              data-jabatan="<?php echo htmlspecialchars($pegawai['jabatan']); ?>"
                              data-unit="<?php echo htmlspecialchars($pegawai['unit_kerja']); ?>"
                              data-telp="<?php echo htmlspecialchars($pegawai['telepon_cuti'] ?? '-'); ?>"
                              data-email="<?php echo htmlspecialchars($pegawai['email'] ?? '-'); ?>"
                              data-alamat="<?php echo htmlspecialchars($pegawai['alamat'] ?? '-'); ?>"
                              title="Lihat Detail">
                        <i class="fa fa-eye"></i> Detail
                      </button>

                      <a class="btn btn-sm action-link edit" href="edit-pegawai.php?nip=<?php echo htmlspecialchars($pegawai['nip']); ?>" title="Edit Data">
                        <i class="fa fa-edit"></i> Edit
                      </a>
                      
                      <button class="btn btn-sm action-link delete" onclick="return confirm('Anda yakin ingin menghapus data pegawai NIP <?php echo htmlspecialchars($pegawai['nip']); ?>? Aksi ini tidak dapat dibatalkan.');" title="Hapus Data">
                        <i class="fa fa-trash"></i> Hapus
                      </button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <footer style="margin-top:16px; text-align:center; color:var(--muted); font-size:0.9rem;">
        &copy; <?php echo date('Y'); ?> Komisi Pemilihan Umum — Sistem Informasi Cuti
      </footer>
    </section>
  </div>

  <div class="modal fade" id="detailPegawaiModal" tabindex="-1" aria-labelledby="detailPegawaiModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="detailPegawaiModalLabel">Detail Data Pegawai</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <h4 id="detailNama" style="font-weight:700; margin-bottom:5px;">-</h4>
          <p id="detailJabatan" class="text-muted" style="font-size:0.95rem; border-bottom:1px solid #eee; padding-bottom:10px; margin-bottom:15px;"></p>

          <dl class="row" style="font-size:0.95rem;">
            <dt class="col-sm-4 text-muted">NIP</dt>
            <dd class="col-sm-8" id="detailNip">-</dd>

            <dt class="col-sm-4 text-muted">Unit Kerja</dt>
            <dd class="col-sm-8" id="detailUnit">-</dd>

            <dt class="col-sm-4 text-muted">Email</dt>
            <dd class="col-sm-8" id="detailEmail">- (Data tidak tersedia di tabel pegawai)</dd>

            <dt class="col-sm-4 text-muted">No. Telepon</dt>
            <dd class="col-sm-8" id="detailTelp">- (Data tidak tersedia di tabel pegawai)</dd>

            <dt class="col-sm-4 text-muted">Alamat</dt>
            <dd class="col-sm-8" id="detailAlamat">- (Data tidak tersedia di tabel pegawai)</dd>
          </dl>

          <h5 style="margin-top:20px; border-top:1px solid #eee; padding-top:10px;">Informasi Cuti</h5>
          <dl class="row" style="font-size:0.95rem;">
            <dt class="col-sm-6 text-muted">Sisa Cuti Tahunan (Tahun Ini)</dt>
            <dd class="col-sm-6" id="detailSisaCuti" style="font-weight:700; color:var(--kpu-red);">12 Hari</dd> 
            <dt class="col-sm-6 text-muted">Terakhir Mengajukan Cuti</dt>
            <dd class="col-sm-6" id="detailTerakhirCuti">10-15 Mei 2024</dd> 
          </dl>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <script src="../assets/js/core/popper.min.js"></script>
  <script src="../assets/js/core/bootstrap.min.js"></script>

  <script>
    // FUNGSI UNTUK MENGISI DATA MODAL DETAIL DARI DATA ATRIBUT
    (function() {
      const detailPegawaiModal = document.getElementById('detailPegawaiModal');
      if (!detailPegawaiModal) return;

      detailPegawaiModal.addEventListener('show.bs.modal', function (event) {
        // Button that triggered the modal
        const button = event.relatedTarget;

        // Extract info from data-bs-* attributes
        const nip = button.getAttribute('data-nip');
        const nama = button.getAttribute('data-nama');
        const jabatan = button.getAttribute('data-jabatan');
        const unit = button.getAttribute('data-unit');
        const telp = button.getAttribute('data-telp');
        const email = button.getAttribute('data-email');
        const alamat = button.getAttribute('data-alamat');

        // Update the modal's content
        this.querySelector('#detailNama').textContent = nama;
        this.querySelector('#detailJabatan').textContent = jabatan;
        this.querySelector('#detailNip').textContent = nip;
        this.querySelector('#detailUnit').textContent = unit;
        this.querySelector('#detailTelp').textContent = telp;
        this.querySelector('#detailEmail').textContent = email;
        this.querySelector('#detailAlamat').textContent = alamat;

        // Catatan: detailSisaCuti dan detailTerakhirCuti menggunakan placeholder karena data cuti yang lebih kompleks memerlukan query database tambahan yang tidak disertakan di sini.
        // Anda perlu membuat endpoint AJAX terpisah dan memanggilnya di sini untuk mengisi data cuti dinamis.

      });
    })();
  </script>
</body>

</html>
<?php
// Tutup koneksi
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>