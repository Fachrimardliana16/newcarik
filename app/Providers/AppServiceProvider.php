<?php

namespace App\Providers;

use App\Models\ArsipDigital;
use App\Models\Disposisi;
use App\Models\ReviewSurat;
use App\Models\Splaner;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Tembusan;
use App\Observers\DisposisiObserver;
use App\Observers\SplanerObserver;
use App\Observers\SuratKeluarObserver;
use App\Observers\SuratMasukObserver;
use App\Policies\ActivityPolicy;
use App\Policies\ArsipDigitalPolicy;
use App\Policies\ReviewSuratPolicy;
use App\Policies\SplanerPolicy;
use App\Policies\TembusanPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        SuratMasuk::observe(SuratMasukObserver::class);
        SuratKeluar::observe(SuratKeluarObserver::class);
        Disposisi::observe(DisposisiObserver::class);
        Splaner::observe(SplanerObserver::class);

        // Rate limiters for public endpoints
        RateLimiter::for('public-form', function ($request) {
            return Limit::perMinutes(5, 5)->by($request->ip());
        });

        RateLimiter::for('qr-verify', function ($request) {
            return Limit::perMinutes(1, 10)->by($request->ip());
        });

        // Register Policies Manually
        Gate::policy(Tembusan::class, TembusanPolicy::class);
        Gate::policy(\App\Models\KodeMasalah::class, \App\Policies\TataNaskahPolicy::class);
        Gate::policy(\App\Models\TingkatKeamanan::class, \App\Policies\TataNaskahPolicy::class);
        Gate::policy(\App\Models\KecepatanNaskah::class, \App\Policies\TataNaskahPolicy::class);
        Gate::policy(\App\Models\JenisNaskah::class, \App\Policies\TataNaskahPolicy::class);
        Gate::policy(ReviewSurat::class, ReviewSuratPolicy::class);
        Gate::policy(ArsipDigital::class, ArsipDigitalPolicy::class);
        Gate::policy(\App\Models\Arsip::class, \App\Policies\ArsipPolicy::class);
        Gate::policy(Splaner::class, SplanerPolicy::class);
        Gate::policy(Activity::class, ActivityPolicy::class);

        Gate::before(function ($user, $ability) {
            return $user->hasRole('super_admin') ? true : null;
        });

        // Menu panel untuk layout Blade (menggantikan navigasi Filament).
        \Illuminate\Support\Facades\View::composer('layouts.panel', function ($view) {
            $panel = request()->attributes->get('carik.panel', 'app');
            $view->with('panel', $panel)
                ->with('menu', \App\Support\PanelMenu::groups($panel))
                ->with('dock', \App\Support\PanelMenu::dock($panel));
        });
    }
}
