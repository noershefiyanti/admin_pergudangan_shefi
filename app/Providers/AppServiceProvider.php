<?php

namespace App\Providers;

use App\Models\LokasiRak;
use App\Models\StokPersediaan;
use App\Services\PeringatanGudangService;
use Illuminate\Support\Facades\Auth;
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
        View::composer(['layouts.app', 'layouts.header', 'layouts.sidebar'], function ($view) {
            $service = $this->app->make(PeringatanGudangService::class);
            $data = $service->ambilUntukPengguna(Auth::user());

            $totalKapasitas = (int) LokasiRak::sum('kapasitas');
            $totalFisik     = (int) StokPersediaan::sum('jumlah_fisik');
            $persenKapasitas = $totalKapasitas > 0
                ? min(100, (int) round(($totalFisik / $totalKapasitas) * 100))
                : 0;

            $view->with([
                'peringatanGudang' => $data['items'],
                'jumlahPeringatan' => $data['total'],
                'persenKapasitas'  => $persenKapasitas,
            ]);
        });
    }
}