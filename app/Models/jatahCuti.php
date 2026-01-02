<?php
// app/Models/Pegawai.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pegawai extends Model
{
    // Pastikan primary key Anda diset jika bukan 'id'
    protected $primaryKey = 'nip'; 
    public $incrementing = false; // Jika NIP bukan auto-increment integer
    protected $keyType = 'string'; // Jika NIP adalah string

    // Relasi untuk Jatah Cuti (Asumsi One-to-One: Satu Pegawai punya satu Jatah Cuti)
    public function jatahCuti()
    {
        return $this->hasOne(JatahCuti::class, 'nip', 'nip');
    }

    // Relasi untuk Pengajuan Cuti (Asumsi One-to-Many: Satu Pegawai punya banyak Pengajuan Cuti)
    public function pengajuanCuti()
    {
        // Ganti 'nip' di sini jika nama foreign key di tabel pengajuan_cuti berbeda
        return $this->hasMany(PengajuanCuti::class, 'nip', 'nip');
    }

    // --- LOGIKA PENGHAPUSAN BERANTAI (CASCADE DELETE) ---
    protected static function boot()
    {
        parent::boot();

        // Ketika data Pegawai akan dihapus (sebelum penghapusan dijalankan)
        static::deleting(function ($pegawai) {
            
            // 1. Hapus semua data Pengajuan Cuti terkait
            // Relasi hasMany akan menghapus semua baris terkait.
            // Metode delete() harus diimplementasikan di model PengajuanCuti jika ada logika khusus.
            $pegawai->pengajuanCuti()->delete();

            // 2. Hapus data Jatah Cuti terkait
            // Relasi hasOne. Pastikan model JatahCuti ada dan benar.
            if ($pegawai->jatahCuti) {
                $pegawai->jatahCuti->delete();
            }

            // Anda juga dapat mengganti blok di atas menjadi:
            // $pegawai->jatahCuti()->delete();
            
        });
    }
}