<?php
use App\Http\Controllers\{AuthController, OrderController};
use Illuminate\Support\Facades\Route;

Route::get('/setup',[AuthController::class,'setupForm'])->name('setup');
Route::post('/setup',[AuthController::class,'setup']);
Route::get('/login',[AuthController::class,'loginForm'])->name('login');
Route::post('/login',[AuthController::class,'login']);
Route::post('/logout',[AuthController::class,'logout'])->name('logout');

Route::middleware('division')->group(function () {
    Route::get('/',[OrderController::class,'dashboard'])->name('dashboard');
    Route::post('/orders',[OrderController::class,'store'])->name('orders.store');
    Route::get('/orders/{order}',[OrderController::class,'show'])->name('orders.show');
    Route::post('/orders/{order}/quotes',[OrderController::class,'addQuote']);
    Route::post('/quotes/{quote}/status',[OrderController::class,'quoteStatus']);
    Route::post('/orders/{order}/confirm',[OrderController::class,'confirm']);
    Route::post('/work-orders/{workOrder}',[OrderController::class,'workOrder']);
    Route::post('/orders/{order}/qc',[OrderController::class,'qc']);
    Route::post('/orders/{order}/shipments',[OrderController::class,'shipment']);
    Route::post('/orders/{order}/rush',[OrderController::class,'rush']);
    Route::post('/rush/{rush}/approve',[OrderController::class,'approveRush']);
    Route::get('/sensors',[OrderController::class,'sensors'])->name('sensors');
    Route::post('/accounts',[AuthController::class,'storeAccount']);
});
