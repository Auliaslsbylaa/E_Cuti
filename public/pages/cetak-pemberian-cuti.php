<?php
// FILE: pages/cetak-pemberian-cuti.php

// Panggil file koneksi database
include '../config/koneksi.php';

// Cek ID Cuti
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("ID cuti tidak ditemukan.");
}

$id_cuti = bersihkan_input($koneksi, $_GET['id']);

// Query untuk mengambil detail cuti dan data pegawai
$query = "
    SELECT p.*, pg.nama as nama_pegawai, pg.nip as nip_pegawai, pg.jabatan, pg.unit_kerja, pg.pangkat_golongan
    FROM pengajuan_cuti p
    JOIN pegawai pg ON p.nip = pg.nip
    WHERE p.id_cuti = '$id_cuti' AND p.status_final = 'Disetujui'
";

$result = mysqli_query($koneksi, $query);

if (mysqli_num_rows($result) == 0) {
    die("Data cuti tidak ditemukan atau belum disetujui (Status Final).");
}

$cuti = mysqli_fetch_assoc($result);

// Format tanggal untuk tampilan
$tgl_mulai = date('d F Y', strtotime($cuti['tgl_mulai']));
$tgl_selesai = date('d F Y', strtotime($cuti['tgl_selesai']));
$tgl_penerbitan = date('d F Y', strtotime($cuti['tgl_pemberian_cuti'] ?: date('Y-m-d'))); // Gunakan tanggal sekarang jika null

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cetak Formulir Cuti - No. <?php echo htmlspecialchars($cuti['nomor_surat_pemberian']); ?></title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; margin: 40px; }
        .container { width: 800px; margin: 0 auto; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .data-table td { padding: 5px 0; border: none; }
        .bordered-table th, .bordered-table td { border: 1px solid #000; padding: 5px; text-align: left; }
        .center { text-align: center; }
        .right { text-align: right; }
        h4, h5 { text-align: center; margin: 5px 0; }
        .ttd { margin-top: 50px; }
        .ttd table td { width: 50%; vertical-align: top; }
        @media print {
            .btn-print { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="center">
            <h4>FORMULIR PEMBERIAN CUTI</h4>
            <h5 style="margin-bottom: 20px;">NOMOR: <?php echo htmlspecialchars($cuti['nomor_surat_pemberian'] ?: '................................................'); ?></h5>
        </div>

        <p><strong>A. DATA PEGAWAI</strong></p>
        <table class="data-table">
            <tr>
                <td width="20%">Nama</td>
                <td width="30%">: <?php echo htmlspecialchars($cuti['nama_pegawai']); ?></td>
                <td width="20%">NIP</td>
                <td width="30%">: <?php echo htmlspecialchars($cuti['nip_pegawai']); ?></td>
            </tr>
            <tr>
                <td>Jabatan</td>
                <td>: <?php echo htmlspecialchars($cuti['jabatan']); ?></td>
                <td>Pangkat/Golongan</td>
                <td>: <?php echo htmlspecialchars($cuti['pangkat_golongan']); ?></td>
            </tr>
            <tr>
                <td>Unit Kerja</td>
                <td colspan="3">: <?php echo htmlspecialchars($cuti['unit_kerja']); ?></td>
            </tr>
        </table>

        <p><strong>B. JENIS CUTI YANG DIAMBIL</strong></p>
        <table class="data-table">
            <tr>
                <td width="50%">1. Cuti Tahunan (<?php echo ($cuti['jenis_cuti'] == 'Cuti Tahunan') ? 'X' : ' '; ?>)</td>
                <td width="50%">2. Cuti Besar (<?php echo ($cuti['jenis_cuti'] == 'Cuti Besar') ? 'X' : ' '; ?>)</td>
            </tr>
            <tr>
                <td>3. Cuti Sakit (<?php echo ($cuti['jenis_cuti'] == 'Cuti Sakit') ? 'X' : ' '; ?>)</td>
                <td>4. Cuti Melahirkan (<?php echo ($cuti['jenis_cuti'] == 'Cuti Melahirkan') ? 'X' : ' '; ?>)</td>
            </tr>
            <tr>
                <td>5. Cuti Karena alasan_cuti Penting (<?php echo ($cuti['jenis_cuti'] == 'Cuti Karena alasan_cuti Penting') ? 'X' : ' '; ?>)</td>
                <td>6. Cuti di Luar Tanggungan Negara (<?php echo ($cuti['jenis_cuti'] == 'Cuti di Luar Tanggungan Negara') ? 'X' : ' '; ?>)</td>
            </tr>
        </table>

        <p><strong>C. alasan_cuti CUTI</strong></p>
        <div style="border: 1px solid #000; padding: 10px; min-height: 50px;">
            <?php echo nl2br(htmlspecialchars($cuti['alasan_cuti'])); ?>
        </div>

        <p><strong>D. LAMANYA CUTI</strong></p>
        <table class="data-table">
            <tr>
                <td width="15%">Selama</td>
                <td width="25%">: <?php echo htmlspecialchars($cuti['lama_cuti_hari']); ?> hari</td>
                <td width="20%">Mulai Tanggal</td>
                <td width="20%">: <?php echo $tgl_mulai; ?></td>
                <td width="5%">s/d</td>
                <td width="15%">: <?php echo $tgl_selesai; ?></td>
            </tr>
        </table>

        <p><strong>E. ALAMAT SELAMA MENJALANKAN CUTI</strong></p>
        <table class="data-table">
            <tr>
                <td width="15%">Alamat</td>
                <td width="65%">: <?php echo htmlspecialchars($cuti['alamat_cuti']); ?></td>
                <td width="5%">Telp</td>
                <td width="15%">: <?php echo htmlspecialchars($cuti['telepon_cuti']); ?></td>
            </tr>
        </table>
        
        <p><strong>F. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI</strong></p>
        <table class="bordered-table center">
            <thead>
                <tr>
                    <th width="25%">DISETUJUI</th>
                    <th width="25%">PERUBAHAN****</th>
                    <th width="25%">DITANGGUHKAN****</th>
                    <th width="25%">TIDAK DISETUJUI****</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?php echo ($cuti['status_final'] == 'Disetujui') ? 'X' : ''; ?></td>
                    <td><?php echo ($cuti['status_final'] == 'Perubahan') ? 'X' : ''; ?></td>
                    <td><?php echo ($cuti['status_final'] == 'Ditangguhkan') ? 'X' : ''; ?></td>
                    <td><?php echo ($cuti['status_final'] == 'Ditolak') ? 'X' : ''; ?></td>
                </tr>
            </tbody>
        </table>
        
        <p style="font-size: 10pt; margin-top: 5px;">*Catatan Pejabat: <?php echo htmlspecialchars($cuti['catatan_pejabat'] ?: '-'); ?></p>


        <div class="ttd">
            <table>
                <tr>
                    <td class="center">
                        Pegawai yang bersangkutan
                        <br><br><br><br>
                        (<?php echo htmlspecialchars($cuti['nama_pegawai']); ?>)
                        <br>
                        NIP. <?php echo htmlspecialchars($cuti['nip_pegawai']); ?>
                    </td>
                    <td class="center">
                        Bengkulu, <?php echo $tgl_penerbitan; ?>
                        <br>
                        Pejabat yang Berwenang Memberikan Cuti
                        <br><br><br><br>
                        (.........................................................)
                        <br>
                        NIP. <?php echo htmlspecialchars($cuti['nip_pejabat_berwenang'] ?: '.........................................................'); ?>
                    </td>
                </tr>
            </table>
        </div>

        <div class="center" style="margin-top: 40px;">
            <button class="btn-print" onclick="window.print()">Cetak Formulir</button>
        </div>

    </div>
    
</body>
</html>