<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CutiController;
use App\Http\Controllers\PegawaiController; 
use App\Http\Controllers\PengajuanCutiController; 

// Ganti return view('welcome') dengan view baru Anda
Route::get('/', function () {
    // Sekarang, ketika mengakses '/', Laravel akan merender view Dashboard Anda.
    return view('pages.dashboard'); 
});

Route::get('/error-test', function () {
    // Rute ini juga akan berfungsi dan menampilkan halaman error Laravel
    return $undefinedVariable;
});

// Route::get('/generate-cuti', [CutiController::class, 'generateDocx'])->name('cuti.generate');


// Otomatis membuat rute untuk index, create, store, show, edit, update, dan destroy
Route::resource('pegawai', PegawaiController::class);

// Menggunakan resource untuk kemudahan, atau delete manual
Route::resource('pengajuan-cuti', PengajuanCutiController::class)->only([
    'destroy' // Hanya mendaftarkan rute DELETE
]);

// Nama rute yang akan kita gunakan adalah: 'pengajuan-cuti.destroy'