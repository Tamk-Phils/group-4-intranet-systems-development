<?php

use App\Http\Controllers\StoreController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('store')->name('store.')->group(function (): void {
    Route::get('/', [StoreController::class, 'index'])->name('index');
    Route::post('/items', [StoreController::class, 'storeItem'])->name('items.store');
    Route::post('/cart/add/{storeItem}', [StoreController::class, 'addToCart'])->name('cart.add');
    Route::patch('/cart/{storeItem}', [StoreController::class, 'updateCart'])->name('cart.update');
    Route::post('/cart/clear', [StoreController::class, 'clearCart'])->name('cart.clear');
    Route::post('/checkout', [StoreController::class, 'checkout'])->name('checkout');
    Route::get('/orders', [StoreController::class, 'orders'])->name('orders.index');
    Route::get('/orders/{storeOrder}', [StoreController::class, 'showOrder'])->name('orders.show');
    Route::patch('/orders/{storeOrder}/status', [StoreController::class, 'updateOrderStatus'])->name('orders.status');
});
