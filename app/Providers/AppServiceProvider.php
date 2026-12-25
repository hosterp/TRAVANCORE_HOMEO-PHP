<?php

namespace App\Providers;

use App\Listeners\AuditAuthEvents;
use App\Models\CustomerInvoice;
use App\Support\Auditing\Auditor;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use OwenIt\Auditing\Contracts\Auditor as AuditorContract;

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
        EncryptCookies::except('pharmacy_audit_click');

        Paginator::defaultView('pagination::pharmacy');

        Route::bind('holding_invoice', fn ($value) => CustomerInvoice::findOrFail($value));
        Route::bind('packing_slip', fn ($value) => CustomerInvoice::findOrFail($value));
        Route::bind('quotation', fn ($value) => CustomerInvoice::findOrFail($value));

        $this->app->singleton(AuditorContract::class, fn ($app) => new Auditor($app));

        Event::listen(Login::class, [AuditAuthEvents::class, 'handleLogin']);
        Event::listen(Logout::class, [AuditAuthEvents::class, 'handleLogout']);
        Event::listen(Failed::class, [AuditAuthEvents::class, 'handleFailed']);
    }
}
