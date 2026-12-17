<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerAddressController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\CustomerProfileController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SpecificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Seller Assistant Agent
|--------------------------------------------------------------------------
| Khai báo các tuyến đường cho hệ thống.
*/

// ==========================================
// 0. TRANG CỬA HÀNG CÔNG KHAI (DIGIZONE)
// ==========================================
Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/products', [ShopController::class, 'products'])->name('shop.products.index');
Route::get('/shop/products/{slug}', [ShopController::class, 'show'])->name('shop.products.show');

// ==========================================
// 1. DÀNH CHO KHÁCH (CHƯA ĐĂNG NHẬP)
// ==========================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [RegisterController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])
        ->middleware('throttle:10,1')
        ->name('register.store');
});

// ==========================================
// 2. DÀNH CHO NGƯỜI DÙNG ĐÃ ĐĂNG NHẬP (AUTH + ACTIVE)
// ==========================================
Route::middleware(['auth', 'active'])->group(function () {
    // Đăng xuất
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Điều hướng thông minh sau khi đăng nhập theo vai trò
    Route::get('/home', function () {
        $user = auth()->user();

        if ($user->isAdmin()) {
            return redirect()->route('dashboard');
        }

        if ($user->isEmployee()) {
            return redirect()->route('products.index');
        }

        if ($user->isCustomer()) {
            return redirect()->route('shop.index');
        }

        abort(403, 'Vai trò tài khoản không hợp lệ.');
    })->name('home');

    // ------------------------------------------
    // CÁC MODULE DÀNH RIÊNG CHO CUSTOMER (GIỎ HÀNG, TÀI KHOẢN & SỔ ĐỊA CHỈ)
    // ------------------------------------------
    Route::middleware('role:customer')->group(function () {
        Route::get('/cart', [CartController::class, 'index'])->name('cart.index')->block(10, 10);
        Route::post('/cart/items', [CartController::class, 'store'])->name('cart.items.store')->block(10, 10);
        Route::patch('/cart/items/{item}', [CartController::class, 'update'])->name('cart.items.update')->block(10, 10);
        Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->name('cart.items.destroy')->block(10, 10);

        // Trang thanh toán và đặt hàng COD
        Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index')->block(10, 10);
        Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store')->block(10, 10);
        Route::get('/orders/{order}/success', [CheckoutController::class, 'success'])->name('orders.success')->block(10, 10);
    });

    Route::middleware('role:customer')->prefix('account')->name('account.')->group(function () {
        Route::get('/profile', [CustomerProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [CustomerProfileController::class, 'update'])->name('profile.update');

        Route::get('/addresses', [CustomerAddressController::class, 'index'])->name('addresses.index');
        Route::post('/addresses', [CustomerAddressController::class, 'store'])->name('addresses.store');
        Route::get('/addresses/{address}/edit', [CustomerAddressController::class, 'edit'])->name('addresses.edit');
        Route::put('/addresses/{address}', [CustomerAddressController::class, 'update'])->name('addresses.update');
        Route::delete('/addresses/{address}', [CustomerAddressController::class, 'destroy'])->name('addresses.destroy');
        Route::patch('/addresses/{address}/default', [CustomerAddressController::class, 'setDefault'])->name('addresses.default');

        Route::get('/orders', [CustomerOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');
    });

    // ------------------------------------------
    // CÁC MODULE DÀNH CHO CẢ ADMIN & EMPLOYEE
    // ------------------------------------------
    Route::middleware('role:admin,employee')->group(function () {
        // Quản lý Sản phẩm (CRUD - Admin & Employee)
        Route::resource('products', ProductController::class);

        // Quản lý Thông số kỹ thuật lồng theo sản phẩm (Admin & Employee)
        Route::resource('products.specifications', SpecificationController::class)
            ->only(['create', 'store', 'edit', 'update', 'destroy']);

        // Quản lý Đánh giá
        Route::get('/reviews', function () {
            return view('reviews');
        })->name('reviews.index');

        // Route test phân quyền nhân sự
        Route::get('/staff/test', function () {
            return '<h3>Khu vực Nhân sự (GET /staff/test): Truy cập hợp lệ!</h3><p><a href="' . route('home') . '">Về trang chính</a></p>';
        })->name('staff.test');
    });

    // ------------------------------------------
    // CÁC MODULE DÀNH RIÊNG CHO ADMIN
    // ------------------------------------------
    Route::middleware('role:admin')->group(function () {
        // Bảng điều khiển (Dashboard)
        Route::get('/dashboard', function () {
            return view('dashboard');
        })->name('dashboard');

        // Quản lý Danh mục (CRUD - chỉ dành cho Admin)
        Route::resource('categories', CategoryController::class)
            ->except(['show']);

        // AI Đề xuất giá & Khuyến mãi
        Route::get('/pricing-suggestions', function () {
            return view('pricing');
        })->name('pricing.index');

        // Route test phân quyền admin
        Route::get('/admin/test', function () {
            return '<h3>Khu vực Admin (GET /admin/test): Truy cập hợp lệ!</h3><p><a href="' . route('home') . '">Về trang chính</a></p>';
        })->name('admin.test');
    });
});

// ==========================================
// 3. ROUTE MẶC ĐỊNH
// ==========================================
Route::get('/', function () {
    return redirect()->route('home');
});
