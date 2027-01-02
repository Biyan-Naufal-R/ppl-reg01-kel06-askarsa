<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminModerasiController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\LamaranController;
use App\Http\Controllers\LowonganController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;

// Penyelesaian dan riwayat pesanan (F-05)
Route::middleware('auth')->prefix('pesanan')->name('pesanan.')->group(function () {
    Route::post('/', [PesananController::class, 'store'])->middleware('non_admin')->name('store');
    Route::get('/riwayat', fn () => redirect()->route('dashboard.pesanan.riwayat'))->name('riwayat');
    Route::get('/{pesanan}', [PesananController::class, 'show'])->name('show');
    Route::post('/{pesanan}/terima', [PesananController::class, 'terima'])->name('terima');
    Route::post('/{pesanan}/tolak', [PesananController::class, 'tolak'])->name('tolak');
    Route::post('/{pesanan}/batalkan', [PesananController::class, 'batalkan'])->name('batalkan');
    Route::post('/{pesanan}/selesaikan', [PesananController::class, 'selesaikan'])->name('selesaikan');
});

Route::get('/',[PageController::class,'home'])->name('home');
Route::get('/jasa',[PageController::class,'services'])->name('services.index');
Route::get('/jasa/{slug}',[PageController::class,'service'])->name('services.show');
Route::middleware(['auth', 'non_admin'])->get('/jasa/{slug}/pesan',[PesananController::class,'create'])->name('pesanan.create');
Route::get('/freelance',fn()=>app(PageController::class)->jobs(request(),'freelance'))->name('jobs.freelance');
Route::get('/full-time',fn()=>app(PageController::class)->jobs(request(),'fulltime'))->name('jobs.fulltime');
Route::get('/lowongan/{slug}',[PageController::class,'job'])->name('jobs.show');
Route::middleware('auth')->group(function(){
    Route::get('/lowongan/{slug}/lamar',[LamaranController::class,'create'])->middleware('non_admin')->name('lamaran.create');
    Route::post('/lowongan/{slug}/lamar',[LamaranController::class,'store'])->middleware('non_admin')->name('lamaran.store');
    Route::get('/lamaran/{lamaran}',[LamaranController::class,'show'])->name('lamaran.show');
    Route::get('/lamaran/{lamaran}/cv',[LamaranController::class,'downloadCv'])->name('lamaran.cv');
    Route::post('/lamaran/{lamaran}/proses',[LamaranController::class,'proses'])->name('lamaran.proses');
    Route::post('/lamaran/{lamaran}/terima',[LamaranController::class,'terima'])->name('lamaran.terima');
    Route::post('/lamaran/{lamaran}/tolak',[LamaranController::class,'tolak'])->name('lamaran.tolak');
});
Route::middleware('auth')->prefix('laporan')->name('laporan.')->group(function(){
    Route::get('/profil-jasa/{profilJasa}',[LaporanController::class,'createProfilJasa'])->middleware('non_admin')->name('create.profil-jasa');
    Route::get('/lowongan/{lowongan}',[LaporanController::class,'createLowongan'])->middleware('non_admin')->name('create.lowongan');
    Route::post('/',[LaporanController::class,'store'])->middleware(['non_admin','throttle:5,1'])->name('store');
    Route::get('/{laporan}',[LaporanController::class,'show'])->name('show');
    Route::post('/{laporan}/status',[LaporanController::class,'updateStatus'])->name('status');
    Route::get('/{laporan}/bukti',[LaporanController::class,'unduhBukti'])->name('bukti');
});
Route::get('/login',fn()=>app(PageController::class)->auth('login'))->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');
Route::get('/daftar',fn()=>app(PageController::class)->auth('register'))->name('register');
Route::post('/daftar', [RegisteredUserController::class, 'store'])->name('register.store');
Route::middleware('auth')->prefix('aktivitas')->name('dashboard.')->group(function () {
    Route::get('/profile', [AccountController::class, 'show'])->name('profile');
    Route::get('/laporan', [LaporanController::class, 'index'])->name('reports');
    Route::get('/edit-profile', [AccountController::class, 'edit'])->name('edit-profile');
    Route::put('/edit-profile', [AccountController::class, 'update'])->name('profile.update');
    Route::get('/edit-profile/foto-profil', [AccountController::class, 'showProfilePhoto'])->name('profile.photo');
    Route::post('/edit-profile/foto-profil', [AccountController::class, 'updateProfilePhoto'])->name('profile.photo.update');
    Route::delete('/edit-profile/foto-profil', [AccountController::class, 'destroyProfilePhoto'])->name('profile.photo.destroy');
    Route::get('/service-form', fn () => redirect()->route('dashboard.edit-profile'))->middleware('non_admin')->name('service-form');

    Route::get('/pesanan-jasa', [PesananController::class, 'pesananProses'])->name('pesanan.proses');
    Route::get('/pesanan-jasa/riwayat', [PesananController::class, 'pesananRiwayat'])->name('pesanan.riwayat');
    Route::get('/permintaan-jasa-masuk', [PesananController::class, 'permintaanProses'])->name('permintaan.proses');
    Route::get('/permintaan-jasa-masuk/riwayat', [PesananController::class, 'permintaanRiwayat'])->name('permintaan.riwayat');

    Route::get('/create-job', [LowonganController::class, 'create'])->middleware('non_admin')->name('create-job');
    Route::post('/create-job', [LowonganController::class, 'store'])->middleware('non_admin')->name('create-job.store');
    Route::get('/create-job/{lowongan}/edit', [LowonganController::class, 'edit'])->middleware('non_admin')->name('create-job.edit');
    Route::put('/create-job/{lowongan}', [LowonganController::class, 'update'])->middleware('non_admin')->name('create-job.update');
    Route::get('/posts', [LowonganController::class, 'index'])->name('posts');
    Route::post('/posts/{lowongan}/toggle', [LowonganController::class, 'toggleStatus'])->middleware('non_admin')->name('posts.toggle');
    Route::post('/posts/{lowongan}/tutup', [LowonganController::class, 'tutup'])->middleware('non_admin')->name('posts.tutup');

    Route::get('/applications', [LamaranController::class, 'index'])->name('applications');
    Route::get('/candidates', [LamaranController::class, 'masuk'])->name('candidates');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'tandaiSemuaDibaca'])->name('notifications.baca-semua');
    Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'tandaiDibaca'])->name('notifications.baca');
    Route::get('/notifikasi/{notification}/buka', [NotificationController::class, 'buka'])->name('notifications.buka');

    // Backward-compatible route names used by sidebar/old links.
    Route::get('/orders', fn () => redirect()->route('dashboard.pesanan.proses'))->name('orders');
    Route::get('/incoming', fn () => redirect()->route('dashboard.permintaan.proses'))->name('incoming');
});
Route::prefix('aktivitas')->name('dashboard.')->group(function(){foreach(['apply'=>'Lamar Pekerjaan','book'=>'Pesan Jasa'] as $key=>$label) Route::get('/'.$key,fn()=>app(PageController::class)->dashboard($label))->name($key);});
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/reports', [AdminController::class, 'laporan'])->name('reports');
    Route::get('/report-detail/{laporan}', [AdminController::class, 'laporanShow'])->name('report-detail');
    Route::post('/report-detail/{laporan}/status', [LaporanController::class, 'updateStatus'])->name('laporan.status');
    Route::post('/reports/{laporan}/nonaktifkan-konten', [AdminModerasiController::class, 'nonaktifkan'])->name('moderasi.nonaktifkan');

    Route::get('/content', [AdminController::class, 'konten'])->name('content');
    Route::post('/content/{jenis}/{id}/aktifkan-kembali', [AdminModerasiController::class, 'aktifkanKembali'])->name('moderasi.aktifkan-kembali');

    Route::get('/users', [AdminController::class, 'akun'])->name('users');
    Route::post('/users/{user}/status', [AdminController::class, 'toggleAkun'])->name('users.status');

    Route::get('/master', [AdminController::class, 'master'])->name('master');
    Route::post('/master/kategori', [AdminController::class, 'storeKategori'])->name('master.kategori.store');
    Route::put('/master/kategori/{masterKategori}', [AdminController::class, 'updateKategori'])->name('master.kategori.update');
    Route::post('/master/wilayah', [AdminController::class, 'storeWilayah'])->name('master.wilayah.store');
    Route::put('/master/wilayah/{masterWilayah}', [AdminController::class, 'updateWilayah'])->name('master.wilayah.update');
});
