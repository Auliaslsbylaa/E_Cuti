<?php
// =================================================================================
// BLOK PHP UNTUK KONEKSI DATABASE DAN LOGIKA LOGIN
// =================================================================================

session_start(); // Selalu mulai sesi di awal

$servername = "localhost";
$username = "root";     // Sesuaikan
$password = "";         // Sesuaikan
$dbname = "db_cutikpu"; // PASTIKAN NAMA DATABASE INI SUDAH ADA

$login_error = '';
$db_error = false;

// 1. Periksa koneksi
$conn = @new mysqli($servername, $username, $password, $dbname); 
if ($conn->connect_error) {
    $db_error = true;
    $login_error = "Koneksi database gagal: " . $conn->connect_error;
}

// 2. Logika Pemrosesan Formulir Login
if ($_SERVER["REQUEST_METHOD"] == "POST" && !$db_error) {
    
    // Ambil dan bersihkan input
    $nip_input = $conn->real_escape_string($_POST['nip'] ?? '');
    $password_input = $_POST['password'] ?? ''; // Jangan di-escape sebelum hash check

    // Cek apakah NIP dan Password diisi
    if (empty($nip_input) || empty($password_input)) {
        $login_error = "NIP dan Password wajib diisi.";
    } else {
        // Query untuk mencari user berdasarkan NIP
        // ASUMSI: Tabel PEGAWAI memiliki kolom NIP dan PASSWORD (plaintext untuk demo)
        $sql = "SELECT nip, nama, jabatan, password FROM pegawai WHERE nip = ?";

        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("s", $nip_input);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                
                // ===================================================================
                // >>> BARIS DEBUGGING SEMENTARA (LIHAT OUTPUT INI DI LAYAR) <<<
                // Baris ini akan menampilkan password dari DB dan yang Anda inputkan.
                // HAPUS atau berikan komentar pada baris ini setelah login berhasil!
                $login_error = "DEBUG: Password DB ({$user['password']}) vs Input ({$password_input}).";
                // ===================================================================
                
                // VERIFIKASI PASSWORD
                // --- PENTING: Untuk demo ini, kita asumsikan password di DB adalah plaintext ---
                if ($password_input === $user['password']) {
                    
                    // Login Sukses
                    $_SESSION['loggedin'] = true;
                    $_SESSION['nip'] = $user['nip'];
                    $_SESSION['nama'] = $user['nama'];
                    $_SESSION['jabatan'] = $user['jabatan'];

                    // Arahkan ke halaman dashboard
                    header("Location: index.php");
                    exit();
                } else {
                    // Password salah
                    $login_error = "Password salah. Silakan coba lagi.";
                }
            } else {
                // NIP tidak ditemukan
                $login_error = "NIP tidak terdaftar.";
            }
            $stmt->close();
        } else {
            $login_error = "Kesalahan internal (Query prepare gagal).";
        }
    }
}

// Tutup koneksi
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
// =================================================================================
// BLOK PHP UNTUK LOGIKA LOGIN SELESAI
// =================================================================================
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="apple-touch-icon" sizes="76x76" href="../assets/img/apple-icon.png">
  <link rel="icon" type="image/png" href="../assets/img/favicon.png">
  <title>
    CutiKPU - Login
  </title>
  <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,900" />
  <link href="../assets/css/nucleo-icons.css" rel="stylesheet" />
  <link href="../assets/css/nucleo-svg.css" rel="stylesheet" />
  <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
  <link id="pagestyle" href="../assets/css/material-dashboard.css?v=3.2.0" rel="stylesheet" />
</head>

<body class="bg-gray-200">
  <div class="container position-sticky z-index-sticky top-0">
    <div class="row">
      <div class="col-12">
        <nav class="navbar navbar-expand-lg blur border-radius-xl top-0 z-index-3 shadow position-absolute my-3 py-2 start-0 end-0 mx-4">
          <div class="container-fluid ps-2 pe-0">
            <a class="navbar-brand font-weight-bolder ms-lg-0 ms-3 " href="javascript:void(0);">
              <img ../assets/img/LogoKPU.png class="navbar-brand-img" width="26" height="26" alt="main_logo">
              CutiKPU Login
            </a>
            <div class="collapse navbar-collapse" id="navigation">
              <ul class="navbar-nav mx-auto">
                </ul>
            </div>
          </div>
        </nav>
        </div>
    </div>
  </div>
  <main class="main-content  mt-0">
    <div class="page-header align-items-start min-vh-100" style="background-image: url('../assets/img/illustrations/cutikpu-bg.jpg');">
      <span class="mask bg-gradient-dark opacity-6"></span>
      <div class="container my-auto">
        <div class="row">
          <div class="col-lg-4 col-md-8 col-12 mx-auto">
            <div class="card z-index-0 fadeIn3 fadeInBottom">
              <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
                <div class="bg-gradient-dark shadow-dark border-radius-lg py-3 pe-1">
                  <h4 class="text-white font-weight-bolder text-center mt-2 mb-0">Masuk ke Sistem Cuti</h4>
                  <p class="text-white text-center text-sm mb-0">Masukkan NIP dan Password Anda</p>
                </div>
              </div>
              <div class="card-body">
                
                <?php if (!empty($login_error)): ?>
                    <div class="alert alert-danger text-white text-sm" role="alert">
                        <strong>Gagal!</strong> <?php echo htmlspecialchars($login_error); ?>
                    </div>
                <?php endif; ?>

                <form role="form" class="text-start" method="POST" action="sign-in.php">
                  <div class="input-group input-group-outline my-3">
                    <label class="form-label">NIP</label>
                    <input type="text" name="nip" class="form-control" required value="<?php echo htmlspecialchars($_POST['nip'] ?? ''); ?>">
                  </div>
                  <div class="input-group input-group-outline mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                  </div>
                  <div class="text-center">
                    <button type="submit" class="btn bg-gradient-dark w-100 my-4 mb-2">Masuk</button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
      <footer class="footer position-absolute bottom-2 py-2 w-100">
        <div class="container">
          <div class="row align-items-center justify-content-lg-between">
            <div class="col-12 col-md-6 my-auto">
              <div class="copyright text-center text-sm text-white text-lg-start">
                © <script>
                  document.write(new Date().getFullYear())
                </script>,
                Aplikasi CutiKPU.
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