<?php

namespace App\Providers;

use App\Models\CartItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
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
        // Chia sẻ tổng số lượng sản phẩm trong giỏ cho layout storefront (1 truy vấn duy nhất khi là Customer)
        View::composer('layouts.shop', function ($view): void {
            $cartTotalQuantity = 0;
            $user = Auth::user();

            if ($user !== null && $user->isCustomer()) {
                $cartTotalQuantity = (int) CartItem::query()
                    ->join('carts', 'carts.id', '=', 'cart_items.cart_id')
                    ->where('carts.user_id', $user->id)
                    ->sum('cart_items.quantity');
            }

            $view->with('cartTotalQuantity', $cartTotalQuantity);
        });
    }
}
