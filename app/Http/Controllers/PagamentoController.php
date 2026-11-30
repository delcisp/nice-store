<?php

namespace App\Http\Controllers;

use App\Models\Pagamento;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class PagamentoController extends Controller
{
    /**
     * Exibe a página de pagamento.
     */
    public function show(Pagamento $pagamento): View
    {
        // Busca o pagamento, o pedido e os produtos relacionados.
        $pagamento->load([
            'pedido.produtos.catalogoProduto'
        ]);

        $pedido = $pagamento->pedido;

        // Prepara os dados no formato esperado pela pagamento.blade.php.
        $dadosPedido = [
            'id' => $pedido->id,
            'cliente' => $pedido->nome_cliente,
            'total' => (float) $pedido->total,

            'pagamento' => [
                'id' => $pagamento->id,
                'status' => $pagamento->status,
                'pix_code' => $pagamento->pix_code,
                'referencia' => $pagamento->referencia,
                'expires_at' => null,
            ],

            'itens' => $pedido->produtos->map(function ($item) {
                $catalogo = $item->catalogoProduto;

                return [
                    'name' => $item->nome_produto,
                    'qty' => (int) $item->quantidade_produto,
                    'price' => (float) $item->preco_produto,
                    'emoji' => $catalogo?->emoji ?? '🛍️',
                    'bg' => $catalogo?->bg ?? '#e9f6ef',
                ];
            })->values()->all(),
        ];

        return view('pagamento', [
            'pedido' => $dadosPedido,
        ]);
    }

    /**
     * Retorna o status atual do pagamento.
     */
    public function status(Pagamento $pagamento): JsonResponse
    {
        // Atualiza os dados consultando novamente o banco.
        $pagamento->refresh();

        return response()->json([
            'status' => $pagamento->status,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }
}
