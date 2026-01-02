<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pegawai extends Model
{
    // Relasi Jatah Cuti (Asumsi One-to-One)
public function jatahCuti()
{
    // Cek: Apakah kolom yang menghubungkan ke tabel 'pegawai' di tabel 'jatah_cuti' bernama 'nip'?
    // Format: $this->hasOne(NamaModelAnak::class, 'nama_foreign_key_di_tabel_anak');
    return $this->hasOne(JatahCuti::class, 'nip'); 
}

// Relasi Pengajuan Cuti (Asumsi One-to-Many)
public function pengajuanCuti()
{
    // Cek: Apakah kolom yang menghubungkan ke tabel 'pegawai' di tabel 'pengajuan_cuti' bernama 'nip'?
    // Format: $this->hasMany(NamaModelAnak::class, 'nama_foreign_key_di_tabel_anak');
    return $this->hasMany(PengajuanCuti::class, 'nip');
}

    // ... sisa model
}



