<?php

namespace App\Providers;

use App\Models\Barang;
use App\Models\Gudang;
use App\Models\KategoriBarang;
use App\Models\LokasiRak;
use App\Models\Pelanggan;
use App\Models\Pemasok;
use App\Models\PenerimaanBarang;
use App\Models\Pengguna;
use App\Models\PesananPembelian;
use App\Models\PesananPenjualan;
use App\Models\StokPersediaan;
use App\Models\SuratJalan;
use App\Policies\BarangPolicy;
use App\Policies\GudangPolicy;
use App\Policies\KategoriBarangPolicy;
use App\Policies\LokasiRakPolicy;
use App\Policies\PelangganPolicy;
use App\Policies\PemasokPolicy;
use App\Policies\PenerimaanBarangPolicy;
use App\Policies\PenggunaPolicy;
use App\Policies\PesananPembelianPolicy;
use App\Policies\PesananPenjualanPolicy;
use App\Policies\SuratJalanPolicy;
use App\Services\PeringatanGudangService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PeringatanGudangService::class);
    }

    public function boot(): void
    {
        $this->registerPolicies();
        $this->registerViewComposers();
    }

    private function registerPolicies(): void
    {
        Gate::policy(Gudang::class, GudangPolicy::class);
        Gate::policy(LokasiRak::class, LokasiRakPolicy::class);
        Gate::policy(KategoriBarang::class, KategoriBarangPolicy::class);
        Gate::policy(Barang::class, BarangPolicy::class);
        Gate::policy(Pemasok::class, PemasokPolicy::class);
        Gate::policy(Pelanggan::class, PelangganPolicy::class);
        Gate::policy(Pengguna::class, PenggunaPolicy::class);
        Gate::policy(PesananPembelian::class, PesananPembelianPolicy::class);
        Gate::policy(PenerimaanBarang::class, PenerimaanBarangPolicy::class);
        Gate::policy(PesananPenjualan::class, PesananPenjualanPolicy::class);
        Gate::policy(SuratJalan::class, SuratJalanPolicy::class);
    }

    private function registerViewComposers(): void
    {
        View::composer(['layouts.app', 'layouts.header', 'layouts.sidebar'], function ($view) {
            static $cachedPayload = null;
            static $cachedUserKey = null;

            /** @var Pengguna|null $user */
            $user = Auth::user();
            $currentUserKey = $user ? "{$user->id}:{$user->peran}:" . ($user->aktif ? '1' : '0') : 'guest';

            if ($cachedPayload === null || $cachedUserKey !== $currentUserKey) {
                if (!$user || !$user->aktif) {
                    $cachedPayload = [
                        'peringatanGudang' => [],
                        'jumlahPeringatan' => 0,
                        'persenKapasitas'  => 0,
                    ];
                } else {
                    /** @var PeringatanGudangService $service */
                    $service = $this->app->make(PeringatanGudangService::class);
                    $data = $service->ambilUntukPengguna($user);

                    $totalKapasitas = (int) LokasiRak::sum('kapasitas');
                    $totalFisik     = (int) StokPersediaan::sum('jumlah_fisik');
                    $persenKapasitas = $totalKapasitas > 0
                        ? min(100, (int) round(($totalFisik / $totalKapasitas) * 100))
                        : 0;

                    $cachedPayload = [
                        'peringatanGudang' => $data['items'],
                        'jumlahPeringatan' => $data['total'],
                        'persenKapasitas'  => $persenKapasitas,
                    ];
                }

                $cachedUserKey = $currentUserKey;
            }

            $view->with($cachedPayload);
        });
    }
}