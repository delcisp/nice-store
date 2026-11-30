
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CatalogoProdutoController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\PagamentoController;

Route::get('/', [CatalogoProdutoController::class, 'index'])
    ->name('welcome');

Route::get('/checkout', [CatalogoProdutoController::class, 'checkout'])
    ->name('checkout');

Route::post('/pedidos', [PedidoController::class, 'store'])
    ->name('pedidos.store');

Route::get('/pagamentos/{pagamento}', [PagamentoController::class, 'show'])
    ->middleware('signed')
    ->name('pagamentos.show');
Route::get('/pagamentos/{pagamento}/status', [PagamentoController::class, 'status'])
    ->middleware('signed')
    ->name('pagamento.status');
Route::post('/pagamentos/{pagamento}/simular-aprovacao', [PagamentoController::class, 'simularAprovacao'])
    ->name('pagamentos.simular-aprovacao');
Route::post('/pagamentos/{pagamento}/simular-recusa', [PagamentoController::class, 'simularRecusa'])->name('pagamentos.simular-recusa');

// Rotas autenticadas do Laravel Jetstream
Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});
