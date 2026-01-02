<?php
// =================================================================================
// BLOK PHP UNTUK PROSES INSERT DATA PEGAWAI
// =================================================================================
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_cutikpu";

$conn = @new mysqli($servername, $username, $password, $dbname);

$message = "";
$status = "";

// Ambil daftar unit kerja yang sudah ada untuk dropdown (opsional)
$list_unit_kerja = [];
if (!$conn->connect_error) {
    $res = $conn->query("SELECT DISTINCT unit_kerja FROM pegawai WHERE unit_kerja != '' ORDER BY unit_kerja ASC");
    while ($row = $res->fetch_assoc()) { $list_unit_kerja[] = $row['unit_kerja']; }
}

// Proses Form saat tombol Simpan ditekan
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nip = $_POST['nip'];
    $nama = $_POST['nama_pegawai'];
    $jabatan = $_POST['jabatan'];
    $unit_kerja = $_POST['unit_kerja'];
    $tanggal_masuk = $_POST['tanggal_masuk'];
    // Kolom masa_kerja di database Anda bertipe string (berdasarkan logika fetch di data-pegawai.php)
    $masa_kerja = $_POST['tanggal_masuk']; 

    $sql = "INSERT INTO pegawai (nip, nama_pegawai, jabatan, unit_kerja, tanggal_masuk, masa_kerja) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssss", $nip, $nama, $jabatan, $unit_kerja, $tanggal_masuk, $masa_kerja);

    if ($stmt->execute()) {
        header("Location: data-pegawai.php?status=success&msg=Data+pegawai+berhasil+ditambahkan");
        exit();
    } else {
        $status = "danger";
        $message = "Gagal menambah data: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>CutiKPU | Tambah Pegawai</title>
    <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,900" />
    <link id="pagestyle" href="../assets/css/material-dashboard.css?v=3.2.0" rel="stylesheet" />
    <style>
        :root { --kpu-red: #C70000; }
        .bg-gradient-kpu { background-image: linear-gradient(195deg, var(--kpu-red) 0%, #a80000 100%) !important; }
    </style>
</head>

<body class="g-sidenav-show bg-gray-100">
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <div class="container-fluid py-4">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
                            <div class="bg-gradient-kpu shadow-primary border-radius-lg pt-4 pb-3">
                                <h6 class="text-white text-capitalize ps-3">Form Tambah Pegawai Baru</h6>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if ($message): ?>
                                <div class="alert alert-<?php echo $status; ?> text-white"><?php echo $message; ?></div>
                            <?php endif; ?>

                            <form role="form" method="POST" action="">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="input-group input-group-static mb-4">
                                            <label>NIP (Nomor Induk Pegawai)</label>
                                            <input type="text" name="nip" class="form-control" placeholder="Contoh: 19900101..." required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="input-group input-group-static mb-4">
                                            <label>Nama Lengkap</label>
                                            <input type="text" name="nama_pegawai" class="form-control" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="input-group input-group-static mb-4">
                                            <label>Jabatan</label>
                                            <input type="text" name="jabatan" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="input-group input-group-static mb-4">
                                            <label>Unit Kerja</label>
                                            <input type="text" name="unit_kerja" list="listUnit" class="form-control" required>
                                            <datalist id="listUnit">
                                                <?php foreach($list_unit_kerja as $u): ?>
                                                    <option value="<?php echo $u; ?>">
                                                <?php endforeach; ?>
                                            </datalist>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="input-group input-group-static mb-4">
                                            <label>Tanggal Masuk / TMT</label>
                                            <input type="date" name="tanggal_masuk" class="form-control" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-end mt-4">
                                    <a href="data-pegawai.php" class="btn btn-light">Batal</a>
                                    <button type="submit" class="btn bg-gradient-kpu text-white">Simpan Data Pegawai</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>