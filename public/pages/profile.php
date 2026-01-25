<?php
session_start();

// Cek apakah user sudah login. Jika belum, arahkan ke halaman login.
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: sign-in.php');
    exit;
}

// Data Pegawai dari Sesi (digunakan untuk mengisi profil)
$logged_in_nip = $_SESSION['nip'] ?? 'NIP Tidak Diketahui';
$logged_in_nama = $_SESSION['nama'] ?? 'Pengguna';
$logged_in_jabatan = $_SESSION['jabatan'] ?? 'Jabatan Tidak Diketahui';


// BLOK PHP UNTUK SIMULASI DATA PEGAWAI
// Di lingkungan nyata, data ini harus diambil dari database berdasarkan NIP pegawai yang login
// Kita akan menggunakan NIP dari sesi untuk mengambil data dari database
// ASUMSI: Data pegawai di bawah adalah yang diambil dari DB berdasarkan $logged_in_nip
$data_pegawai = [
    'nama' => $logged_in_nama, // Menggunakan nama dari sesi
    'nip' => $logged_in_nip,   // Menggunakan NIP dari sesi
    'jabatan' => $logged_in_jabatan, // Menggunakan jabatan dari sesi
    
    // Data lain diisi dengan data dummy atau diambil dari DB di implementasi nyata
    'pangkat_golongan' => 'Pembina Utama Muda (IV/c)',
    'unit_kerja' => 'Sekretariat KPU Provinsi Bengkulu',
    'tanggal_lahir' => '20 Juni 1979',
    'agama' => 'Islam',
    'status_perkawinan' => 'Menikah',
    'alamat_tinggal' => 'Jl. Pahlawan No. 123, Bengkulu',
    'email' => 'kemas.ajir@kpu.go.id',
    'telepon' => '081234567890',
    'foto_profil' => '../assets/img/team-2.jpg' // Contoh path gambar
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="apple-touch-icon" sizes="76x76" href="../assets/img/apple-icon.png">
  <link rel="icon" type="image/png" href="../assets/img/favicon.png">
  <title>
    CutiKPU - Profil Pegawai
  </title>
  <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,900" />
  <link href="../assets/css/nucleo-icons.css" rel="stylesheet" />
  <link href="../assets/css/nucleo-svg.css" rel="stylesheet" />
  <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
  <link id="pagestyle" href="../assets/css/material-dashboard.css?v=3.2.0" rel="stylesheet" />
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
          <a class="nav-link text-dark" href="../pages/pengajuan-cuti-db-ready.php">
            <i class="material-symbols-rounded opacity-5">event_note</i>
            <span class="nav-link-text ms-1">Pengajuan Cuti</span>
          </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-dark" href="../pages/riwayat-cuti.php">
                <i class="material-symbols-rounded opacity-5">history</i>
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
                <i class="material-symbols-rounded opacity-5">calendar_month</i>
                <span class="nav-link-text ms-1">Sisa Cuti</span>
            </a>
        </li>
        <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs text-dark font-weight-bolder opacity-8">Akun</h6>
        </li>
        <li class="nav-item">
          <a class="bg-gradient-kpu shadow-dark- text-white" href="../pages/profile.php">
            <i class="material-symbols-rounded opacity-5">person</i>
            <span class="nav-link-text ms-1">Profil Saya</span>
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
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Profil Saya</li>
          </ol>
          <h6 class="font-weight-bolder mb-0">Profil Saya</h6>
        </nav>
        <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
          <ul class="navbar-nav ms-md-auto d-flex align-items-center justify-content-end">
            <li class="nav-item d-flex align-items-center">
              <a href="../pages/sign-in.html" class="nav-link text-body font-weight-bold px-0">
                <i class="material-symbols-rounded">logout</i>
                <span class="d-sm-inline d-none">Keluar</span>
              </a>
            </li>
          </ul>
        </div>
      </div>
    </nav>
    <div class="container-fluid px-2 px-md-4">
        <div class="page-header min-height-300 border-radius-xl mt-4" style="background-image: url('https://images.unsplash.com/photo-1531518574942-2616857321ac?ixlib=rb-4.0.3&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=1500&q=80');">
            <span class="mask bg-gradient-primary opacity-6"></span>
        </div>
        <div class="card card-body mx-3 mx-md-4 mt-n6">
            <div class="row gx-4 mb-2">
                <div class="col-auto">
                    <div class="avatar avatar-xl position-relative">
                        <img src="<?php echo $data_pegawai['foto_profil']; ?>" alt="profile_image" class="w-100 border-radius-lg shadow-sm">
                    </div>
                </div>
                <div class="col-auto my-auto">
                    <div class="h-100">
                        <h5 class="mb-1">
                            <?php echo $data_pegawai['nama']; ?>
                        </h5>
                        <p class="mb-0 font-weight-normal text-sm">
                            <?php echo $data_pegawai['jabatan']; ?> | NIP: <?php echo $data_pegawai['nip']; ?>
                        </p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 my-sm-auto ms-sm-auto me-sm-0 mx-auto mt-3">
                    <div class="nav-wrapper position-relative end-0">
                        <button class="btn btn-sm bg-gradient-info mb-0 w-100" type="button">
                            <i class="fas fa-camera me-2"></i> Ganti Foto Profil
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid py-4">
      <div class="row">

        <div class="col-12 col-xl-4">
            <div class="card h-100">
                <div class="card-header pb-0 p-3">
                    <div class="row">
                        <div class="col-md-8 d-flex align-items-center">
                            <h6 class="mb-0">Informasi Dasar Kepegawaian</h6>
                        </div>
                    </div>
                </div>
                <div class="card-body p-3">
                    <p class="text-sm">
                        Data ini bersifat permanen dan hanya dapat diubah oleh Administrator HRD.
                    </p>
                    <hr class="horizontal gray-light my-2">
                    <ul class="list-group">
                        <li class="list-group-item border-0 ps-0 pt-0 text-sm"><strong class="text-dark">NIP:</strong> &nbsp; <?php echo $data_pegawai['nip']; ?></li>
                        <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">Jabatan:</strong> &nbsp; <?php echo $data_pegawai['jabatan']; ?></li>
                        <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">Pangkat/Gol.:</strong> &nbsp; <?php echo $data_pegawai['pangkat_golongan']; ?></li>
                        <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">Unit Kerja:</strong> &nbsp; <?php echo $data_pegawai['unit_kerja']; ?></li>
                        <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">Tgl. Lahir:</strong> &nbsp; <?php echo $data_pegawai['tanggal_lahir']; ?></li>
                        <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">Agama:</strong> &nbsp; <?php echo $data_pegawai['agama']; ?></li>
                        <li class="list-group-item border-0 ps-0 pb-0 text-sm"><strong class="text-dark">Status Kawin:</strong> &nbsp; <?php echo $data_pegawai['status_perkawinan']; ?></li>
                    </ul>
                </div>
            </div>
        </div>
        
        <div class="col-12 col-xl-8 mt-4 mt-xl-0">
            <div class="card h-100">
                <div class="card-header pb-0 p-3">
                    <h6 class="mb-0">Edit Informasi Kontak & Pengaturan</h6>
                </div>
                <div class="card-body p-3">
                    <form role="form" method="POST" action="update_profile.php">
                        
                        <p class="text-uppercase text-sm">Informasi Kontak</p>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="input-group input-group-static mb-4">
                                    <label>Alamat Email</label>
                                    <input type="email" class="form-control" name="email" value="<?php echo $data_pegawai['email']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="input-group input-group-static mb-4">
                                    <label>Nomor Telepon/HP</label>
                                    <input type="tel" class="form-control" name="telepon" value="<?php echo $data_pegawai['telepon']; ?>">
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="input-group input-group-static mb-4">
                                    <label>Alamat Tinggal</label>
                                    <textarea class="form-control" name="alamat_tinggal" rows="3"><?php echo $data_pegawai['alamat_tinggal']; ?></textarea>
                                </div>
                            </div>
                        </div>

                        <hr class="horizontal dark mt-0">
                        
                        <p class="text-uppercase text-sm">Pengaturan Akun</p>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="input-group input-group-static mb-4">
                                    <label>Username</label>
                                    <input type="text" class="form-control" name="username" value="kemas_ajir" readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="input-group input-group-static mb-4">
                                    <label>Perbarui Kata Sandi</label>
                                    <input type="password" class="form-control" name="password_new" placeholder="Kosongkan jika tidak ingin mengubah">
                                </div>
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn bg-gradient-dark my-4 mb-2">Simpan Perubahan</button>
                        </div>
                    </form>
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
                </script>,
                made with <i class="fa fa-heart"></i> by Creative Tim.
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