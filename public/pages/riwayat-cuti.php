<?php
// riwayat-cuti.php (final - sidebar inline, pagination, export CSV, autocomplete, modal, AJAX)
// ------------------------------------------------------------------------------

// ================== KONFIGURASI & INISIALISASI ==================
$is_operator = true; // Set to true for operator/admin view

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_cutikpu";

$db_error = false;
$db_error_message = '';
$data_riwayat_cuti = [];

// FILTER dari GET (sanitize dasar)
$filter_nama = isset($_GET['nama']) ? trim(htmlspecialchars($_GET['nama'])) : ''; // Digunakan untuk mencari NIP atau Nama
$filter_jenis = isset($_GET['jenis_cuti']) ? trim(htmlspecialchars($_GET['jenis_cuti'])) : '';
$filter_tgl_mulai = isset($_GET['tanggal_mulai_filter']) ? $_GET['tanggal_mulai_filter'] : '';
$filter_tgl_selesai = isset($_GET['tanggal_selesai_filter']) ? $_GET['tanggal_selesai_filter'] : '';

// Conditional classes for Material Dashboard's is-filled state
$is_nama_filled_class = !empty($filter_nama) ? ' is-filled' : '';
$is_tgl_mulai_filled_class = !empty($filter_tgl_mulai) ? ' is-filled' : '';
$is_tgl_selesai_filled_class = !empty($filter_tgl_selesai) ? ' is-filled' : '';
// Cek apakah ada filter yang aktif untuk tombol Reset
$filter_active = !empty($filter_nama) || !empty($filter_jenis) || !empty($filter_tgl_mulai) || !empty($filter_tgl_selesai);


// Pagination
$per_page = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $per_page;

// Master jenis cuti
$jenis_cuti_options = ['Cuti Tahunan', 'Cuti Besar', 'Cuti Sakit', 'Cuti Melahirkan', 'Cuti Karena Alasan Penting', 'Cuti di Luar Tanggungan Negara'];

// Koneksi
$conn = @new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    $db_error = true;
    $db_error_message = "Koneksi Gagal: " . $conn->connect_error;
}

/* Fungsi format tanggal */
function format_tgl_indo($tanggal) {
    if (!$tanggal || $tanggal == '0000-00-00') return '-';
    $nama_bulan = array(1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des');
    $tahun = substr($tanggal, 0, 4);
    $bulan = (int)substr($tanggal, 5, 2);
    $tgl = substr($tanggal, 8, 2);
    return $tgl . " " . $nama_bulan[$bulan] . " " . $tahun;
}

/* Fungsi membantu untuk badge status - diubah ke kelas Material Dashboard */
function get_status_badge($status) {
    $s = htmlspecialchars($status);
    $class = 'badge-secondary';
    // Mapping status ke kelas Material Dashboard (dengan gradient untuk visual yang lebih baik)
    if ($s == 'Disetujui') $class = 'bg-gradient-success';
    elseif ($s == 'Ditolak') $class = 'bg-gradient-danger';
    elseif ($s == 'Menunggu') $class = 'bg-gradient-info';
    elseif ($s == 'Ditangguhkan') $class = 'bg-gradient-warning';
    return "<span class='badge {$class}' style='font-size:.75rem;padding:.5em .8em;'>{$s}</span>";
}

/* ================== Build WHERE CLAUSES (reuseable) ================== */
$where_clauses = [];
$params = [];
$types = '';

// Gabungkan pencarian NIP dan Nama menggunakan filter_nama
if (!empty($filter_nama)) {
    // ASUMSI: Nama Pegawai ada di kolom p.nama_pegawai
    $where_clauses[] = "(p.nama_pegawai LIKE ? OR pc.nip LIKE ?)";
    $params[] = "%{$filter_nama}%";
    $params[] = "%{$filter_nama}%";
    $types .= 'ss';
}

if (!empty($filter_jenis)) {
    $where_clauses[] = "pc.jenis_cuti = ?";
    $params[] = $filter_jenis;
    $types .= 's';
}
if (!empty($filter_tgl_mulai) && !empty($filter_tgl_selesai)) {
    // overlap: pengajuan yang periode-nya menyentuh rentang filter
    $where_clauses[] = "(pc.tanggal_mulai <= ? AND pc.tanggal_selesai >= ?)";
    $params[] = $filter_tgl_selesai;
    $params[] = $filter_tgl_mulai;
    $types .= 'ss';
} elseif (!empty($filter_tgl_mulai)) {
    $where_clauses[] = "pc.tanggal_selesai >= ?";
    $params[] = $filter_tgl_mulai;
    $types .= 's';
} elseif (!empty($filter_tgl_selesai)) {
    $where_clauses[] = "pc.tanggal_mulai <= ?";
    $params[] = $filter_tgl_selesai;
    $types .= 's';
}

$where_sql = '';
if (!empty($where_clauses)) {
    $where_sql = " WHERE " . implode(" AND ", $where_clauses);
}

/* ================== EXPORT CSV ================== */
if (!$db_error && isset($_GET['export']) && $_GET['export'] === 'csv') {
    $sql_csv = "
        SELECT pc.id_cuti, pc.jenis_cuti, pc.tanggal_mulai, pc.tanggal_selesai, pc.lama_cuti_hari,
               pc.status, p.nama_pegawai AS nama, p.nip, pc.keterangan AS catatan_atasan
        FROM pengajuan_cuti pc
        JOIN pegawai p ON pc.nip = p.nip
        {$where_sql}
        ORDER BY pc.tanggal_pengajuan DESC
    ";
    if ($stmt_csv = $conn->prepare($sql_csv)) {
        if (!empty($params)) {
            $stmt_csv->bind_param($types, ...$params);
        }
        $stmt_csv->execute();
        $res_csv = $stmt_csv->get_result();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=riwayat_cuti_export_' . date('Ymd_His') . '.csv');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'NIP', 'Nama', 'Jenis Cuti', 'Tanggal Mulai', 'Tanggal Selesai', 'Lama (hari)', 'Status', 'Catatan Atasan']);
        while ($r = $res_csv->fetch_assoc()) {
            fputcsv($out, [
                $r['id_cuti'],
                $r['nip'],
                $r['nama'],
                $r['jenis_cuti'],
                $r['tanggal_mulai'],
                $r['tanggal_selesai'],
                $r['lama_cuti_hari'],
                $r['status'],
                $r['catatan_atasan']
            ]);
        }
        fclose($out);
        exit;
    } else {
        $db_error = true;
        $db_error_message = "Gagal menyiapkan export CSV: " . $conn->error;
    }
}

/* ================== TOTAL COUNT (untuk pagination) ================== */
$total_rows = 0;
if (!$db_error) {
    $count_sql = "
        SELECT COUNT(*) AS total
        FROM pengajuan_cuti pc
        JOIN pegawai p ON pc.nip = p.nip
        {$where_sql}
    ";
    if ($stmt_count = $conn->prepare($count_sql)) {
        if (!empty($params)) {
            $stmt_count->bind_param($types, ...$params);
        }
        $stmt_count->execute();
        $res_count = $stmt_count->get_result();
        $rowc = $res_count->fetch_assoc();
        $total_rows = intval($rowc['total'] ?? 0);
        $total_pages = max(1, ceil($total_rows / $per_page)); // Calculate total pages here
        $stmt_count->close();
    } else {
        $db_error = true;
        $db_error_message = "Gagal menghitung total: " . $conn->error;
    }
}

/* ================== AMBIL DATA (dengan pagination) ================== */
if (!$db_error) {
    $sql = "
        SELECT pc.id_cuti, pc.jenis_cuti, pc.tanggal_mulai, pc.tanggal_selesai, pc.lama_cuti_hari,
               pc.status, p.nama_pegawai AS nama, p.nip, pc.keterangan AS catatan_atasan
        FROM pengajuan_cuti pc
        JOIN pegawai p ON pc.nip = p.nip
        {$where_sql}
        ORDER BY pc.tanggal_pengajuan DESC
        LIMIT ? OFFSET ?
    ";
    if ($stmt = $conn->prepare($sql)) {
        if (!empty($params)) {
            $bind_types = $types . 'ii';
            $bind_values = array_merge($params, [$per_page, $offset]);
            $stmt->bind_param($bind_types, ...$bind_values);
        } else {
            // Handle case where there are no WHERE params, still need to bind LIMIT/OFFSET
            $stmt->bind_param('ii', $per_page, $offset);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        while ($r = $result->fetch_assoc()) {
            $data_riwayat_cuti[] = $r;
        }
        $stmt->close();
    } else {
        $db_error = true;
        $db_error_message = "Gagal mempersiapkan query data: " . $conn->error;
    }
}

/* UTILITY */
function build_query($overrides = []) {
    $params = array_merge($_GET, $overrides);
    unset($params['nip']);
    return http_build_query($params);
}

// untuk highlight active - ambil file name
$current_file = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="apple-touch-icon" sizes="76x76" href="../assets/img/apple-icon.png">
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <title>
        CutiKPU | Riwayat Cuti
    </title>
    
    <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Roboto:300,400,500,700,900|Roboto+Slab:400,700" />
    <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,900" />
    <link href="../assets/css/nucleo-icons.css" rel="stylesheet" />
    <link href="../assets/css/nucleo-svg.css" rel="stylesheet" />
    <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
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
                    <a class="nav-link text-dark" href="../pages/pengajuan-cuti.php">
                        <i class="material-symbols-rounded opacity-5">event_note</i>
                        <span class="nav-link-text ms-1">Pengajuan Cuti</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active bg-gradient-kpu text-white" href="../pages/riwayat-cuti.php">
                        <i class="material-symbols-rounded opacity-5">list_alt</i>
                        <span class="nav-link-text ms-1">Riwayat Cuti</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="
                    nav-link text-dark " href="../pages/sisa-cuti.php">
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
            </ul>
        </div>
        <div class="sidenav-footer position-absolute w-100 bottom-0 ">
            <div class="mx-3">
                <a class="btn bg-gradient-kpu w-100" href="javascript:void(0);" type="button">Bantuan</a>
            </div>
        </div>
    </aside>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" data-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-transparent mb-0 pb-0 pt-1 px-0 me-sm-6 me-5">
                        <li class="breadcrumb-item text-sm"><a class="opacity-5 text-dark" href="javascript:;">Pages</a></li>
                        <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Riwayat Cuti</li>
                    </ol>
                    <h6 class="font-weight-bolder mb-0">Riwayat Pengajuan Cuti</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    </div>
            </div>
        </nav>
        <div class="container-fluid py-4">
            <div class="row">
                <div class="col-12">
                    <div class="card my-4">
                        <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
                            <div class="bg-gradient-kpu shadow-dark border-radius-lg pt-4 pb-3">
                                <h6 class="text-white text-capitalize ps-3">Riwayat Pengajuan Cuti</h6>
                            </div>
                        </div>
                        <div class="card-body px-0 pb-2">
                            
                            <form method="GET" action="" class="p-3 pt-0" id="filter-form">
                                <div class="row g-2 align-items-end">
                                    <div class="col-lg-3 col-md-4 col-sm-6 suggestions">
                                        <p class="text-sm mb-1"><span class="font-weight-bold ms-1">Cari</span></p>
                                        <div class="input-group input-group-outline<?php echo $is_nama_filled_class; ?>">
                                            <input id="namaInput" name="nama" type="text" autocomplete="off" class="form-control" value="<?php echo htmlspecialchars($filter_nama); ?>" placeholder="Masukkan NIP/Nama Pegawai">
                                        </div>
                                        <div id="suggestionsList" class="suggestions-list" style="display:none;"></div>
                                    </div>
                                    <div class="col-lg-3 col-md-4 col-sm-6">
                                        <p class="text-sm mb-1"><span class="font-weight-bold ms-1">Jenis Cuti</span></p>
                                        <div class="input-group input-group-outline is-filled">
                                            <select name="jenis_cuti" class="form-control">
                                                <option value="" class="text-dark">-- Semua Jenis Cuti --</option>
                                                <?php foreach ($jenis_cuti_options as $j): ?>
                                                    <option value="<?php echo htmlspecialchars($j); ?>" <?php if ($filter_jenis === $j) echo 'selected'; ?>><?php echo htmlspecialchars($j); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-lg-2 col-md-4 col-sm-6">
                                        <p class="text-sm mb-1"><span class="font-weight-bold ms-1">Tanggal Mulai</span></p>
                                        <div class="input-group input-group-outline <?php echo $is_tgl_mulai_filled_class; ?>">
                                            <input name="tanggal_mulai_filter" type="date" class="form-control" value="<?php echo htmlspecialchars($filter_tgl_mulai); ?>" onfocus="this.showPicker()">
                                        </div>
                                    </div>
                                    <div class="col-lg-2 col-md-4 col-sm-6">
                                        <p class="text-sm mb-1"><span class="font-weight-bold ms-1">Tanggal Akhir</span></p>
                                        <div class="input-group input-group-outline <?php echo $is_tgl_selesai_filled_class; ?>">
                                            <input name="tanggal_selesai_filter" type="date" class="form-control" value="<?php echo htmlspecialchars($filter_tgl_selesai); ?>" onfocus="this.showPicker()">
                                        </div>
                                    </div>
                                    <div class="col-lg-2 col-md-4 col-sm-6 text-end">
                                        <button type="submit" class="btn btn-primary btn-sm mb-0 me-2"><i class="fas fa-search"></i> Filter</button>
                                        <?php if ($filter_active): ?>
                                            <a href="riwayat-cuti.php" class="btn btn-outline-secondary btn-sm mb-0 me-2"><i class="fas fa-undo"></i> Reset</a>
                                        <?php endif; ?>
                                        <a href="?<?php echo build_query(['export' => 'csv']); ?>" class="btn btn-success btn-sm mb-0"><i class="fas fa-file-export"></i> Export CSV</a>
                                    </div>
                                </div>
                            </form>
                            <hr class="horizontal dark mt-0 mb-3">

                            <?php if ($db_error) : ?>
                                <div class="alert alert-danger mx-3" role="alert">
                                    <strong>Kesalahan Database!</strong> Gagal memuat data. Pesan: <?php echo htmlspecialchars($db_error_message); ?>
                                </div>
                            <?php endif; ?>
                            <div class="table-responsive p-0">
                                <table class="table align-items-center mb-0">
                                    <thead>
                                        <tr>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-4">Pegawai</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Jenis Cuti</th>
                                                <!-- <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Alasan Cuti</th> -->
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Periode Cuti</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Lama (Hari)</th>
                                            <!-- <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Tanggal Pengajuan</th> -->
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Status</th>
                                            <th class="text-secondary opacity-7">Aksi</th>
                                        </tr>
                                    </thead>
                                    
                                    <tbody>
                                        <?php if (empty($data_riwayat_cuti)): ?>
                                            <tr>
                                                <td colspan="6" class="text-center text-sm text-secondary py-3">
                                                    <?php echo ($filter_active ? "Tidak ada riwayat pengajuan cuti yang ditemukan sesuai filter yang diberikan." : "Tidak ada riwayat pengajuan cuti yang ditemukan."); ?>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($data_riwayat_cuti as $cuti): ?>
                                                <tr id="row-<?php echo htmlspecialchars($cuti['id_cuti']); ?>">
                                                    <td class="ps-4">
                                                        <div class="d-flex flex-column justify-content-center">
                                                            <h6 class="mb-0 text-sm"><?php echo htmlspecialchars($cuti['nama']); ?></h6>
                                                            <p class="text-xs text-secondary mb-0">NIP: <?php echo htmlspecialchars($cuti['nip']); ?></p>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($cuti['jenis_cuti']); ?></p>
                                                    </td>
                                                    <td class="align-middle text-center">
                                                        <span class="text-secondary text-xs font-weight-bold">
                                                            <?php echo format_tgl_indo($cuti['tanggal_mulai']); ?> s/d <?php echo format_tgl_indo($cuti['tanggal_selesai']); ?>
                                                        </span>
                                                    </td>
                                                    <td class="align-middle text-center">
                                                        <span class="text-dark text-xs font-weight-bolder">
                                                            <?php echo htmlspecialchars($cuti['lama_cuti_hari']); ?>
                                                        </span>
                                                    </td>
                                                    <td class="align-middle text-center status-cell">
                                                        <?php echo get_status_badge($cuti['status']); ?>
                                                    </td>
                                                    
                                                    <td class="align-middle d-flex">
                                                        <?php if ($is_operator): ?>
                                                        <a href="javascript:void(0);" 
                                                            class="btn btn-action detail btn-detail" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#detailModal"
                                                            data-id="<?php echo htmlspecialchars($cuti['id_cuti']); ?>" 
                                                            data-toggle="tooltip" 
                                                            data-original-title="Detail Pengajuan">
                                                             <i class="fas fa-eye me-1"></i> Detail
                                                        </a>
                                                        <?php endif; ?>

                                                        <a href="generate-cuti.php?id=<?php echo htmlspecialchars($cuti['id_cuti']); ?>" 
                                                             class="btn btn-action download" 
                                                             data-toggle="tooltip" 
                                                             data-original-title="Download Formulir Cuti"
                                                             target="_blank">
                                                             <i class="fas fa-file-download me-1"></i> Formulir
                                                         </a>
                                                        
                                                         <?php if ($cuti['status'] == 'Menunggu'): ?>
                                                            <a href="javascript:void(0);" 
                                                                class="btn btn-action edit btn-edit" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#editModal"
                                                                data-id="<?php echo htmlspecialchars($cuti['id_cuti']); ?>" 
                                                                data-toggle="tooltip" 
                                                                data-original-title="Edit Pengajuan">
                                                                <i class="fas fa-edit me-1"></i> Edit
                                                             </a>
                                                            
                                                             <?php if ($is_operator): ?>
                                                                 <a href="javascript:void(0);" 
                                                                    class="btn btn-action process btn-process" 
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#processModal"
                                                                    data-id="<?php echo htmlspecialchars($cuti['id_cuti']); ?>" 
                                                                    data-toggle="tooltip" 
                                                                    data-original-title="Keputusan Pejabat">
                                                                     <i class="fas fa-check me-1"></i> Proses
                                                                 </a>
                                                             <?php endif; ?>
                                                         <?php endif; ?>
                                                        
                                                         <button class="btn btn-action delete btn-delete" 
                                                                 data-id="<?php echo htmlspecialchars($cuti['id_cuti']); ?>" 
                                                                 title="Hapus Pengajuan">
                                                                 <i class="fas fa-trash me-1"></i> Hapus
                                                          </button>
                                                        
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center px-4 pt-3">
                                <div class="text-muted small">Menampilkan halaman <?php echo $page; ?> dari <?php echo $total_pages ?? 1; ?> — Total data: <?php echo $total_rows; ?></div>
                                
                                <?php if ($total_pages > 1): ?>
                                    <nav aria-label="Page navigation example">
                                        <ul class="pagination pagination-primary">
                                            <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                                                <a class="page-link" href="?<?php echo build_query(['page' => $page - 1]); ?>" aria-label="Previous">
                                                    <span aria-hidden="true">&laquo;</span>
                                                </a>
                                            </li>

                                            <?php
                                                $start_page = max(1, $page - 2);
                                                $end_page = min($total_pages, $page + 2);
                                                if ($end_page - $start_page < 4) {
                                                    $start_page = max(1, $end_page - 4);
                                                }
                                                if ($end_page - $start_page < 4) {
                                                    $end_page = min($total_pages, $start_page + 4);
                                                }
                                            ?>
                                            <?php if ($start_page > 1) : ?>
                                                <li class="page-item"><a class="page-link" href="?<?php echo build_query(['page' => 1]); ?>">1</a></li>
                                                <?php if ($start_page > 2) : ?>
                                                    <li class="page-item disabled"><a class="page-link">...</a></li>
                                                <?php endif; ?>
                                            <?php endif; ?>

                                            <?php for ($i = $start_page; $i <= $end_page; $i++) : ?>
                                                <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?<?php echo build_query(['page' => $i]); ?>"><?php echo $i; ?></a>
                                                </li>
                                            <?php endfor; ?>

                                            <?php if ($end_page < $total_pages) : ?>
                                                <?php if ($end_page < $total_pages - 1) : ?>
                                                    <li class="page-item disabled"><a class="page-link">...</a></li>
                                                <?php endif; ?>
                                                <li class="page-item"><a class="page-link" href="?<?php echo build_query(['page' => $total_pages]); ?>"><?php echo $total_pages; ?></a></li>
                                            <?php endif; ?>

                                            <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                                                <a class="page-link" href="?<?php echo build_query(['page' => $page + 1]); ?>" aria-label="Next">
                                                    <span aria-hidden="true">&raquo;</span>
                                                </a>
                                            </li>
                                        </ul>
                                    </nav>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal fade" id="detailModal" tabindex="-1" role="dialog" aria-labelledby="detailModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                    <div class="modal-content">
                        
                        <div class="modal-header bg-gradient-kpu text-white p-3">
                            <h5 class="modal-title font-weight-normal text-white" id="detailModalLabel">Detail Pengajuan Cuti #<span id="d-id"></span></h5>
                            <button type="button" class="btn-close text-white" data-bs-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>

                        <div class="modal-body p-3">
                            <div id="modal-loader" class="text-center p-5">
                                <i class="fas fa-spinner fa-spin fa-2x text-kpu"></i>
                                <p class="text-sm mt-2">Memuat Detail Cuti...</p>
                            </div>
                            <div id="modal-content-ajax">
                            </div>
                        </div>

                        <div class="modal-footer">
                            <a id="d-formulir" class="btn btn-outline-secondary btn-sm" href="#" target="_blank"><i class="fas fa-file-download me-1"></i> Download Formulir</a> 
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header bg-gradient-kpu text-white p-3">
                            <h5 class="modal-title font-weight-normal text-white" id="editModalLabel">Edit Pengajuan Cuti #<span id="e-id"></span></h5>
                            <button type="button" class="btn-close text-white" data-bs-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body p-3">
                            <div id="modal-edit-loader" class="text-center p-5">
                                <i class="fas fa-spinner fa-spin fa-2x text-kpu"></i>
                                <p class="text-sm mt-2">Memuat Form Edit Cuti...</p>
                            </div>
                            <div id="modal-edit-content-ajax" class="p-4">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" form="form-edit-cuti" class="btn bg-gradient-kpu btn-sm">Simpan Perubahan</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal fade" id="processModal" tabindex="-1" role="dialog" aria-labelledby="processModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header bg-gradient-kpu text-white p-3">
                            <h5 class="modal-title font-weight-normal text-white" id="processModalLabel">Keputusan Pejabat untuk Cuti #<span id="p-id"></span></h5>
                            <button type="button" class="btn-close text-white" data-bs-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body p-3">
                            <div id="modal-process-loader" class="text-center p-5">
                                <i class="fas fa-spinner fa-spin fa-2x text-kpu"></i>
                                <p class="text-sm mt-2">Memuat Form Keputusan...</p>
                            </div>
                            <div id="modal-process-content-ajax" class="p-4">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" form="form-proses-cuti" class="btn bg-gradient-kpu btn-sm" id="btn-submit-proses">Simpan Keputusan</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal fade" id="confirmationModal" tabindex="-1" role="dialog" aria-labelledby="confirmModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="confirmModalLabel">Konfirmasi</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body" id="confirmModalBody"></div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="button" class="btn btn-primary btn-sm" id="confirmActionButton">Lanjutkan</button>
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
                                made with <i class="fa fa-heart"></i> by
                                <a href="javascript:void(0);" class="font-weight-bold" target="_blank">CutiKPU Team</a>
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
    
    // riwayat-cuti.php (Logika JavaScript BARU)

// riwayat-cuti.php (Logika JavaScript FINAL yang sudah diperbaiki)

<script>
    // =================================================================
    // FUNGSI UTILITY BARU (MENGGANTI ALERT() DENGAN NOTIFIKASI KUSTOM)
    // =================================================================

    // Fungsi utilitas untuk menampilkan notifikasi kustom (Toast/Snackbar)
    function showCustomNotification(message, type = 'success') {
        let bgColor = 'bg-gradient-success';
        let icon = 'check';

        if (type === 'error') {
            bgColor = 'bg-gradient-danger';
            icon = 'warning';
        } else if (type === 'warning') {
            bgColor = 'bg-gradient-warning';
            icon = 'priority_high';
        }

        const notificationHtml = `
            <div class="alert ${bgColor} text-white alert-dismissible fade show text-center" role="alert" style="position: fixed; top: 10px; right: 10px; z-index: 9999; min-width: 300px;">
                <span class="alert-icon align-middle">
                    <span class="material-icons text-md">${icon}</span>
                </span>
                <span class="alert-text ms-2">${message}</span>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        `;

        const container = document.createElement('div');
        container.innerHTML = notificationHtml;
        const alertElement = container.firstChild;
        document.body.appendChild(alertElement);

        // Hilangkan notifikasi setelah 4 detik
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getInstance(alertElement);
            if (bsAlert) {
                bsAlert.close();
            } else if (alertElement.parentNode) {
                 alertElement.parentNode.removeChild(alertElement);
            }
        }, 4000);
    }

    // Hapus fungsi showConfirm lama

    // Inisialisasi Modal Bootstrap
    const detailModalEl = document.getElementById('detailModal');
    const detailModal = detailModalEl ? new bootstrap.Modal(detailModalEl) : null;
    
    const editModalEl = document.getElementById('editModal');
    const editModal = editModalEl ? new bootstrap.Modal(editModalEl) : null;
    
    const prosesModalEl = document.getElementById('processModal'); // Pastikan ID ini benar
    const prosesModal = prosesModalEl ? new bootstrap.Modal(prosesModalEl) : null;

    // =================================================================
    // 1. FUNGSI AJAX SUBMISSION (EDIT & PROSES)
    // =================================================================

    // Fungsi untuk menangani submission form Edit via AJAX
    function handleEditSubmit(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        const id_cuti = formData.get('id_cuti'); 

        const submitBtn = form.querySelector('#btn-submit-edit') || document.querySelector('#editModal .btn[type="submit"]'); 
        const originalText = submitBtn ? submitBtn.innerHTML : 'Simpan Perubahan';

        if(submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Menyimpan...';
        }
        
        fetch('edit-cuti.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(j => {
            if (editModal) editModal.hide();

            if (j.success) {
                showCustomNotification(j.message || 'Perubahan cuti berhasil disimpan.', 'success'); 
                // Reload halaman untuk melihat perubahan
                setTimeout(() => { 
                    location.reload(); 
                }, 500); 
            } else {
                showCustomNotification('Gagal menyimpan perubahan: ' + (j.message || 'Terjadi kesalahan tidak dikenal.'), 'error');
            }
        })
        .catch(err => {
            console.error('AJAX Error:', err);
            showCustomNotification('Terjadi kesalahan jaringan saat menyimpan data.', 'error');
        })
        .finally(() => {
            if(submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        });
    }

    // Fungsi untuk menangani submission form Proses via AJAX (FIXED)
    function handleProcessSubmit(e) {
        e.preventDefault(); // <<< FIX KRITIS: MENGHENTIKAN NAVIGASI KE HALAMAN JSON MENTAH
        const form = e.target;
        const formData = new FormData(form);
        const id = formData.get('id_cuti'); 
        
        const submitBtn = document.getElementById('btn-submit-proses'); 
        const originalText = submitBtn ? submitBtn.innerHTML : 'Simpan Keputusan';

        if(submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Memproses...';
        }
        
        fetch('proses-cuti-ajax.php', { 
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(j => {
            if (prosesModal) prosesModal.hide();

            if (j.success) {
                showCustomNotification(j.message || 'Pengajuan berhasil diproses.', 'success');
                
                // >>>>>>>>>> PERBAIKAN: MEMUAT ULANG HALAMAN SETELAH SUKSES <<<<<<<<<<
                setTimeout(() => {
                    location.reload(); 
                }, 500); 
                // >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
                
            } else {
                showCustomNotification('Gagal memproses pengajuan: ' + (j.message || 'Terjadi kesalahan tidak dikenal.'), 'error');
            }
        })
        .catch(err => {
            console.error('AJAX Error:', err);
            showCustomNotification('Terjadi kesalahan jaringan saat memproses.', 'error');
        })
        .finally(() => {
            if(submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        });
    }
    
    // =================================================================
    // 2. EVENT LISTENERS TOMBOL Aksi (SIMPLIFIED & FIXED)
    // =================================================================
    document.addEventListener('DOMContentLoaded', function() {

        // 1. DETAIL Button (Modal AJAX)
        document.querySelectorAll('.btn-detail').forEach(b => {
            b.addEventListener('click', function(e) {
                e.preventDefault();
                const id = this.dataset.id;
                
                document.getElementById('d-id').textContent = id;
                
                // Fix ID: Gunakan ID modal umum sesuai HTML yang ada di file Anda
                const loader = document.getElementById('modal-loader'); 
                const content = document.getElementById('modal-content-ajax');
                const dFormulir = document.getElementById('d-formulir');
                
                content.innerHTML = '';
                if (loader) loader.style.display = 'block';
                if (dFormulir) dFormulir.href = 'generate-cuti.php?id=' + encodeURIComponent(id);

                fetch('detail-cuti.php?id=' + encodeURIComponent(id)) 
                    .then(res => res.text())
                    .then(html => {
                        content.innerHTML = html;
                        if (loader) loader.style.display = 'none';
                    })
                    .catch(err => {
                        console.error('AJAX Error (Detail):', err);
                        if (loader) loader.style.display = 'none';
                        content.innerHTML = '<div class="alert alert-danger p-3 my-3">Gagal memuat detail cuti.</div>';
                    });
                    
                if (detailModal) detailModal.show();
            });
        });

        // 2. EDIT Button (Modal AJAX) - Konfirmasi Dihilangkan, Langsung Buka Modal
        document.querySelectorAll('.btn-edit').forEach(b => {
            b.addEventListener('click', function(e) {
                e.preventDefault();
                const id = this.dataset.id;
                
                document.getElementById('e-id').textContent = id; 
                
                const content = document.getElementById('modal-edit-content-ajax'); 
                const loader = document.getElementById('modal-edit-loader');
                
                content.innerHTML = '';
                if (loader) loader.style.display = 'block';

                fetch('edit-cuti.php?id=' + encodeURIComponent(id)) 
                    .then(res => res.text())
                    .then(html => {
                        content.innerHTML = html;
                        if (loader) loader.style.display = 'none';
                        
                        const form = document.getElementById('form-edit-cuti'); // ID form di fragment edit-cuti.php
                        if(form) {
                            // Listener ke event 'submit' standar
                            form.removeEventListener('submit', handleEditSubmit);
                            form.addEventListener('submit', handleEditSubmit);
                        }
                    })
                    .catch(err => {
                        console.error('AJAX Error (Edit):', err);
                        if (loader) loader.style.display = 'none';
                        content.innerHTML = '<div class="alert alert-danger p-3 my-3">Gagal memuat form edit cuti.</div>';
                    });
                        
                if (editModal) editModal.show();
            });
        });
      
        // 3. PROSES Button (Modal AJAX) - Konfirmasi Dihilangkan, LISTENER KRITIS DIPERBAIKI
        document.querySelectorAll('.btn-process').forEach(b => {
            b.addEventListener('click', function(e) {
                e.preventDefault();
                const id = this.dataset.id;
                
                document.getElementById('p-id').textContent = id;
                
                const content = document.getElementById('modal-process-content-ajax');
                const loader = document.getElementById('modal-process-loader');
                
                content.innerHTML = '';
                if (loader) loader.style.display = 'block';

                fetch('proses-cuti.php?id=' + encodeURIComponent(id)) 
                    .then(res => res.text())
                    .then(html => {
                        content.innerHTML = html;
                        if (loader) loader.style.display = 'none';
                        
                        const form = document.getElementById('form-proses-cuti');
                        if(form) {
                            // >>>>>> FIX KRITIS: Ganti 'validProcessSubmit' ke 'submit' standar
                            form.removeEventListener('submit', handleProcessSubmit); 
                            form.addEventListener('submit', handleProcessSubmit); 
                        }
                    })
                    .catch(err => {
                        console.error('AJAX Error (Proses):', err);
                        if (loader) loader.style.display = 'none';
                        content.innerHTML = '<div class="alert alert-danger p-3 my-3">Gagal memuat form proses cuti.</div>';
                    });
                        
                if (prosesModal) prosesModal.show();
            });
        });
        
        // 4. HAPUS Button (Kembalikan ke konfirmasi sederhana bawaan browser)
        document.querySelectorAll('.btn-delete').forEach(b => {
            b.addEventListener('click', function(e) {
                e.preventDefault();
                const id = this.dataset.id;
                
                if (confirm("Anda yakin ingin menghapus pengajuan cuti ID #" + id + "? Aksi ini tidak dapat dibatalkan.")) {
                    location.href = 'hapus-cuti.php?id=' + encodeURIComponent(id);
                }
            });
        });
    });
</script>
    <script src="../assets/js/material-dashboard.min.js?v=3.2.0"></script>

</body>
</html>
<?php
// Tutup koneksi
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>