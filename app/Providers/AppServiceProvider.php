<?php

namespace App\Providers;

use App\Models\Offer;
use App\Models\Product;
use App\Models\Review;
use App\Models\Transaction;
use App\Policies\OfferPolicy;
use App\Policies\ProductPolicy;
use App\Policies\ReviewPolicy;
use App\Policies\TransactionPolicy;
use Illuminate\Support\Facades\Gate;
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
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Offer::class, OfferPolicy::class);
        Gate::policy(Transaction::class, TransactionPolicy::class);
        Gate::policy(Review::class, ReviewPolicy::class);
    }
}