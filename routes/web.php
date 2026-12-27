<?php

use App\Http\Controllers\AuditFisikController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DaftarAmbilBarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GudangController;
use App\Http\Controllers\KartuStokController;
use App\Http\Controllers\KategoriBarangController;
use App\Http\Controllers\LokasiRakController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PemasokController;
use App\Http\Controllers\PenempatanRakController;
use App\Http\Controllers\PenerimaanBarangController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PesananPembelianController;
use App\Http\Controllers\PesananPenjualanController;
use App\Http\Controllers\SuratJalanController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/signin', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/signin', [AuthController::class, 'login'])->name('login.post');

    Route::get('/signup', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/signup', [AuthController::class, 'register'])->name('register.post');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::patch('/profil', [AuthController::class, 'updateProfile'])->name('profil.update');

    // Dashboard (semua peran aktif yang sudah login)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 1. Admin Sistem: Manajemen Pengguna & struktur lokasi/rak
    Route::middleware('role:admin_sistem')->group(function () {
        Route::resource('pengguna', PenggunaController::class)
            ->except(['create', 'show', 'edit']);
        Route::patch('pengguna/{pengguna}/toggle-aktif', [PenggunaController::class, 'toggleAktif'])
            ->name('pengguna.toggle-aktif');

        Route::resource('gudang', GudangController::class)->except(['create', 'show', 'edit']);
        Route::resource('lokasi-rak', LokasiRakController::class)->except(['create', 'show', 'edit']);
    });

    // 2. Data Induk (Master Data)
    Route::middleware('role:admin_sistem,admin_gudang,manajer')->group(function () {
        Route::resource('kategori-barang', KategoriBarangController::class)->except(['create', 'show', 'edit']);
        Route::resource('barang', BarangController::class)->except(['create', 'show', 'edit']);
        Route::resource('pemasok', PemasokController::class)->except(['create', 'show', 'edit']);
        Route::resource('pelanggan', PelangganController::class)->except(['create', 'show', 'edit']);
    });

    // 3. Pesanan Pembelian (PO)
    Route::middleware('role:admin_sistem,admin_gudang,manajer')->group(function () {
        Route::resource('pesanan-pembelian', PesananPembelianController::class)
            ->except(['create', 'show', 'edit', 'update']);
    });
    Route::middleware('role:manajer')->group(function () {
        Route::patch('pesanan-pembelian/{pesananPembelian}/setujui', [PesananPembelianController::class, 'approve'])
            ->name('pesanan-pembelian.approve');
    });

    // 4. Penerimaan Barang (GRN)
    Route::middleware('role:admin_sistem,admin_gudang,manajer,pemeriksa_kualitas,operator')->group(function () {
        Route::resource('penerimaan-barang', PenerimaanBarangController::class)
            ->except(['create', 'show', 'edit', 'update']);
    });
    Route::middleware('role:pemeriksa_kualitas')->group(function () {
        Route::patch('penerimaan-barang/{penerimaanBarang}/qc', [PenerimaanBarangController::class, 'verifikasiQc'])
            ->name('penerimaan-barang.verifikasi-qc');
    });

    // 5. Penempatan ke Rak (Put-away)
    Route::middleware('role:admin_sistem,operator,admin_gudang,manajer')->group(function () {
        Route::get('penempatan-rak', [PenempatanRakController::class, 'index'])
            ->name('penempatan-rak.index');
    });
    Route::middleware('role:operator')->group(function () {
        Route::patch('penerimaan-barang/{penerimaanBarang}/simpan-rak', [PenerimaanBarangController::class, 'simpanKeRak'])
            ->name('penerimaan-barang.simpan-rak');
        Route::patch('penempatan-rak/{rincian}/rak', [PenempatanRakController::class, 'updateRak'])
            ->name('penempatan-rak.update-rak');
        Route::patch('penempatan-rak/{rincian}/simpan', [PenempatanRakController::class, 'simpan'])
            ->name('penempatan-rak.simpan');
    });

    // 6. Pesanan Penjualan (SO) & Surat Jalan
    Route::middleware('role:admin_sistem,admin_gudang,manajer')->group(function () {
        Route::resource('pesanan-penjualan', PesananPenjualanController::class)
            ->except(['create', 'show', 'edit', 'update']);
        Route::post('pesanan-penjualan/{pesananPenjualan}/proses-ambil', [PesananPenjualanController::class, 'prosesAmbil'])
            ->name('pesanan-penjualan.proses-ambil');
        Route::patch('pesanan-penjualan/{pesananPenjualan}/batalkan', [PesananPenjualanController::class, 'batalkan'])
            ->name('pesanan-penjualan.batalkan');
    });

    Route::middleware('role:admin_sistem,admin_gudang,manajer,pemeriksa_kualitas')->group(function () {
        Route::resource('surat-jalan', SuratJalanController::class)
            ->except(['create', 'show', 'edit', 'update']);
    });
    Route::middleware('role:admin_sistem,admin_gudang')->group(function () {
        Route::patch('surat-jalan/{suratJalan}/terkirim', [SuratJalanController::class, 'tandaiTerkirim'])
            ->name('surat-jalan.terkirim');
    });

    // 7. Daftar Ambil Barang (Picking)
    Route::middleware('role:admin_sistem,operator,pemeriksa_kualitas,admin_gudang,manajer')->group(function () {
        Route::get('daftar-ambil', [DaftarAmbilBarangController::class, 'index'])
            ->name('daftar-ambil.index');
    });
    Route::middleware('role:operator')->group(function () {
        Route::patch('daftar-ambil/{daftarAmbil}/konfirmasi', [DaftarAmbilBarangController::class, 'konfirmasi'])
            ->name('daftar-ambil.konfirmasi');
        Route::post('daftar-ambil/so/{pesananPenjualan}/selesaikan', [DaftarAmbilBarangController::class, 'selesaikanSo'])
            ->name('daftar-ambil.selesaikan-so');
    });

    // 8. Audit Fisik (Stock Opname) & Kartu Stok
    Route::middleware('role:admin_sistem,manajer,admin_gudang,operator')->group(function () {
        Route::resource('audit-fisik', AuditFisikController::class)
            ->except(['create', 'show', 'edit', 'update']);
    });
    Route::middleware('role:manajer')->group(function () {
        Route::patch('audit-fisik/{auditFisik}/mulai', [AuditFisikController::class, 'mulai'])
            ->name('audit-fisik.mulai');
        Route::patch('audit-fisik/{auditFisik}/setujui', [AuditFisikController::class, 'setujui'])
            ->name('audit-fisik.setujui');
    });
    Route::middleware('role:operator')->group(function () {
        Route::patch('audit-fisik/{auditFisik}/rincian', [AuditFisikController::class, 'updateRincian'])
            ->name('audit-fisik.update-rincian');
    });

    Route::middleware('role:admin_sistem,admin_gudang,manajer,pemeriksa_kualitas,operator')->group(function () {
        Route::get('kartu-stok', [KartuStokController::class, 'index'])->name('kartu-stok.index');
    });
});