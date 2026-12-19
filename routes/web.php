<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Redirect halaman awal: ke dashboard jika sudah login, ke signin jika belum
Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Guest Routes (hanya bisa diakses kalau BELUM login)
Route::middleware('guest')->group(function () {
    Route::get('/signin', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/signin', [AuthController::class, 'login'])->name('login.post');

    Route::get('/signup', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/signup', [AuthController::class, 'register'])->name('register.post');
});

// Authenticated Routes (wajib login)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard (semua peran yang sudah login bisa akses)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 1. Khusus Admin Sistem (Manajemen Pengguna)
    Route::middleware('role:admin_sistem')->group(function () {
        // Route::resource('pengguna', PenggunaController::class);
    });

    // 2. Data Induk (admin_sistem, manajer, admin_gudang)
    Route::middleware('role:admin_sistem,manajer,admin_gudang')->group(function () {
        // Route::resource('kategori-barang', KategoriBarangController::class);
        // Route::resource('barang', BarangController::class);
        // Route::resource('gudang', GudangController::class);
        // Route::resource('lokasi-rak', LokasiRakController::class);
        // Route::resource('pemasok', PemasokController::class);
        // Route::resource('pelanggan', PelangganController::class);
    });

    // 3. Barang Masuk / Inbound (admin_sistem, manajer, admin_gudang, pemeriksa_kualitas)
    Route::middleware('role:admin_sistem,manajer,admin_gudang,pemeriksa_kualitas')->group(function () {
        // Route::resource('pesanan-pembelian', PesananPembelianController::class);
        // Route::resource('penerimaan-barang', PenerimaanBarangController::class);
    });

    // 4. Barang Keluar / Outbound (admin_sistem, manajer, admin_gudang, operator)
    Route::middleware('role:admin_sistem,manajer,admin_gudang,operator')->group(function () {
        // Route::resource('pesanan-penjualan', PesananPenjualanController::class);
        // Route::resource('daftar-ambil-barang', DaftarAmbilBarangController::class);
        // Route::resource('surat-jalan', SuratJalanController::class);
    });

    // 5. Pengendalian Stok & Audit Fisik (semua peran)
    // Route::get('mutasi-stok', [MutasiStokController::class, 'index'])->name('mutasi-stok.index');
    // Route::resource('penghitungan-fisik', PenghitunganFisikController::class);
});