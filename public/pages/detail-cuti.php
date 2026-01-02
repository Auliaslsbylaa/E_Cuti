<?php
// =========================================================================
// detail-cuti.php - FRAGMENT HTML untuk Modal Detail
// Status: Diperbaiki untuk menampilkan data persetujuan
// =========================================================================

// ================== KONFIGURASI DATABASE ==================
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_cutikpu";

$conn = @new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die('<div class="alert alert-danger p-3 my-3">❌ Kesalahan Koneksi Database: ' . htmlspecialchars($conn->connect_error) . '</div>');
}

// ================== FUNGSI UTILITY ==================

/* Fungsi format tanggal */
function format_tgl_indo($tanggal) {
    if (empty($tanggal) || $tanggal == '0000-00-00') return '—';
    $nama_bulan = array(1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
    $tahun = substr($tanggal, 0, 4);
    $bulan = (int)substr($tanggal, 5, 2);
    $tgl = substr($tanggal, 8, 2);
    return $tgl . " " . $nama_bulan[$bulan] . " " . $tahun;
}

// Fungsi badge status
function get_badge_class($status) {
    $s = strtoupper($status);
    if ($s == 'DISETUJUI') return 'DISETUJUI';
    if ($s == 'DITOLAK') return 'DITOLAK';
    return 'MENUNGGU'; 
}

// ================== LOGIKA PENGAMBILAN DATA ==================

$id_cuti = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id_cuti === 0) {
    die('<div class="alert alert-danger p-3 my-3">❌ ID Pengajuan Cuti tidak valid.</div>');
}

// Query mengambil semua data yang dibutuhkan, termasuk data persetujuan
$sql = "
    SELECT pc.jenis_cuti, pc.tanggal_mulai, pc.tanggal_selesai, pc.lama_cuti_hari, pc.alamat_cuti, pc.alasan_cuti,
           pc.status, pc.tanggal_persetujuan, pc.catatan_pejabat, pc.tanggal_pengajuan,
           p.nama_pegawai, p.nip, p.jabatan
    FROM pengajuan_cuti pc
    JOIN pegawai p ON pc.nip = p.nip
    WHERE pc.id_cuti = ?
";

$data = null;
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param('i', $id_cuti);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();
}
$conn->close();

if (!$data) {
    die('<div class="alert alert-warning p-3 my-3">⚠️ Data pengajuan cuti ID #' . $id_cuti . ' tidak ditemukan.</div>');
}

// Mapping data
$nama_pegawai = $data['nama_pegawai'] ?? 'N/A';
$nip = $data['nip'] ?? 'N/A';
$jabatan = $data['jabatan'] ?? 'N/A';
$jenis_cuti = $data['jenis_cuti'] ?? 'N/A';
$periode = format_tgl_indo($data['tanggal_mulai']) . " s/d " . format_tgl_indo($data['tanggal_selesai']);
$lama_cuti_hari = ($data['lama_cuti_hari'] ?? 0) . " hari";
$alamat_cuti = $data['alamat_cuti'] ?? '— (Tidak diisi)';
$alasan_cuti = $data['alasan_cuti'] ?? '— (Tidak ada alasan yang dicatat)';

$status = $data['status'] ?? 'PENDING';
// FIX: Menggunakan kunci 'tanggal_persetujuan'
$tanggal_keputusan = format_tgl_indo($data['tanggal_persetujuan'] ?? null); 
$catatan_pejabat = $data['catatan_pejabat'] ?? '— (Belum ada catatan dari pejabat yang berwenang)';
$tanggal_diajukan = format_tgl_indo($data['tanggal_pengajuan'] ?? null);

?>

<style>
/* PENTING: Anda harus mendefinisikan variabel CSS ini di halaman riwayat-cuti.php 
   atau ganti dengan warna hex standar. */
:root {
    --kpu-red: #C70000;
    --kpu-light-red: #ffebeb;
    --kpu-dark-red: #8e0000;
}
.section { padding: 20px 30px 10px 30px; border-bottom: 1px solid #eeeeee; }
.section:last-of-type { border-bottom: none; padding-bottom: 20px; }
.section-title {
    font-weight: 700; margin-bottom: 15px; color: var(--kpu-red); display: flex;
    align-items: center; font-size: 16px; padding-bottom: 5px;
    border-bottom: 2px solid var(--kpu-light-red); 
}
.material-symbols-rounded { 
    font-family: 'Material Symbols Rounded';
    font-size: 22px; margin-right: 10px; vertical-align: middle; line-height: 1;
}
.detail-table { width: 100%; border-collapse: collapse; }
.detail-table td { vertical-align: top; padding: 8px 0; }
.detail-table .label { width: 180px; font-size: 14px; font-weight: 500; color: #555; padding-right: 15px; }
.detail-table .value { font-size: 14px; color: #333; line-height: 1.4; }
.detail-table .value .highlight {
    font-weight: 600; color: var(--kpu-dark-red); background-color: var(--kpu-light-red); 
    padding: 5px 10px; border-radius: 4px; display: inline-block;
}
.alasan-section textarea {
  width: 100%; box-sizing: border-box; height: 100px; border: 1px solid #e0e0e0;
  border-radius: 6px; padding: 12px; background: #f8f8f8; font-size: 14px;
  resize: vertical; line-height: 1.5; outline: none; color: #333;
}
.badge-detail {
  color: white; padding: 6px 14px; border-radius: 4px; font-size: 13px;
  font-weight: 700; display: inline-block; text-transform: uppercase;
  min-width: 100px; text-align: center; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}
.badge-detail.DISETUJUI { background: #28a745; }
.badge-detail.DITOLAK { background: #C70000; }
.badge-detail.MENUNGGU { background: #ffc107; color: #333; }
</style>

<div class="modal-body-wrapper p-0">
    <div class="section">
      <div class="section-title"><span class="material-symbols-rounded">badge</span> Informasi Pemohon</div>
      <table class="detail-table">
          <tr><td class="label">Nama Pegawai</td><td class="value"><?= htmlspecialchars($nama_pegawai) ?></td></tr>
          <tr><td class="label">NIP</td><td class="value"><?= htmlspecialchars($nip) ?></td></tr>
          <tr><td class="label">Jabatan</td><td class="value"><?= htmlspecialchars($jabatan) ?></td></tr>
          <tr><td class="label">Tanggal Pengajuan</td><td class="value"><?= $tanggal_diajukan ?></td></tr>
      </table>
    </div>

    <div class="section">
      <div class="section-title"><span class="material-symbols-rounded">calendar_month</span> Detail Pengajuan</div>
      <table class="detail-table">
          <tr><td class="label">Jenis Cuti</td><td class="value"><?= htmlspecialchars($jenis_cuti) ?></td></tr>
          <tr><td class="label">Periode Cuti</td><td class="value"><span class="highlight"><?= $periode ?></span></td></tr> 
          <tr><td class="label">Lama Cuti</td><td class="value"><span class="highlight"><?= $lama_cuti_hari ?></span></td></tr>
          <tr><td class="label">Alamat Selama Cuti</td><td class="value"><?= htmlspecialchars($alamat_cuti) ?></td></tr>
      </table>
    </div>

    <div class="section alasan-section">
      <div class="section-title"><span class="material-symbols-rounded">rate_review</span> Alasan Pengajuan</div>
      <textarea readonly><?= htmlspecialchars($alasan_cuti) ?></textarea>
    </div>

    <div class="section">
      <div class="section-title"><span class="material-symbols-rounded">task_alt</span> Keputusan Pejabat</div>
      <table class="detail-table">
          <tr>
              <td class="label">Status Persetujuan</td>
              <td class="value"><span class="badge-detail <?= get_badge_class($status) ?>"><?= htmlspecialchars($status) ?></span></td>
          </tr>
          <tr>
              <td class="label">Tanggal Keputusan</td>
              <td class="value"><?= $tanggal_keputusan ?></td>
          </tr>
          <tr>
              <td class="label">Catatan Pejabat</td>
              <td class="value"><?= htmlspecialchars($catatan_pejabat) ?></td>
          </tr>
      </table>
    </div>
</div>