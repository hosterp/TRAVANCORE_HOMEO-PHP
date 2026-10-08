<?php

namespace App\Providers;

use App\Models\CustomerInvoice;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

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
        Paginator::defaultView('pagination::pharmacy');

        Route::bind('holding_invoice', fn ($value) => CustomerInvoice::findOrFail($value));
        Route::bind('packing_slip', fn ($value) => CustomerInvoice::findOrFail($value));
        Route::bind('quotation', fn ($value) => CustomerInvoice::findOrFail($value));
    }
}
