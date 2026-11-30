<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CatalogoProdutoController;
use App\Http\Controllers\PedidoController;


Route::get('/', [CatalogoProdutoController::class, 'index'])->name('welcome');
Route::get('/checkout', [CatalogoProdutoController::class, 'checkout'])->name('checkout');
Route::post('/pedidos', [PedidoController::class, 'store'])->name('pedidos.store');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});
