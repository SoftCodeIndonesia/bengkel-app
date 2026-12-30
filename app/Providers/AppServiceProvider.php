<?php

namespace App\Providers;

use App\Models\Bill;
use App\Models\Invoice;
use App\Models\JobOrderSublet;
use App\Models\Purchase;
use Illuminate\Database\Eloquent\Relations\Relation;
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
        Relation::morphMap([
            'invoice' => Invoice::class,
            'bill' => Bill::class,
            'purchase' => Purchase::class,
            'sublet' => JobOrderSublet::class,
        ]);
    }
}
