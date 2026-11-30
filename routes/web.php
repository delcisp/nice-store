<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CatalogoProdutoController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\PagamentoController;


Route::get('/', [CatalogoProdutoController::class, 'index'])->name('welcome');
Route::get('/checkout', [CatalogoProdutoController::class, 'checkout'])->name('checkout');
Route::post('/pedidos', [PedidoController::class, 'store'])->name('pedidos.store');
Route::get('/pagamentos/{pagamento}', [PagamentoController::class, 'show'])->name('pagamentos.show');
Route::get('/pagamentos/{pagamento}', [PagamentoController::class, 'show'])->name('pagamentos.show');
Route::get('/pagamentos/{pagamento}/status', [PagamentoController::class, 'status'])->name('pagamento.status');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});
