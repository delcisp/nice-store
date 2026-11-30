<?php

namespace App\Http\Controllers;

use App\Models\CatalogoProduto;
use App\Models\Pedido;
use App\Models\Produto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PedidoController extends Controller
{
    public function store(Request $request)
    {
        // 1. Validar os dados recebidos
        $dados = $request->validate([
            'nome_cliente' => ['required', 'string', 'max:255'],
            'email_cliente' => ['required', 'email', 'max:255'],

            'itens' => ['required', 'array', 'min:1'],
            'itens.*.produto_id' => [
                'required',
                'integer',
                'distinct',
                'exists:catalogo_produtos,id'
            ],
            'itens.*.quantidade' => [
                'required',
                'integer',
                'min:1',
                'max:99'
            ],
        ]);

        // 2. Consultar os produtos ativos no banco
        $ids = collect($dados['itens'])
            ->pluck('produto_id');

        $produtos = CatalogoProduto::whereIn('id', $ids)
            ->where('ativo', true)
            ->get()
            ->keyBy('id');

        // Verificar se todos os produtos existem e estão ativos
        if ($produtos->count() !== $ids->count()) {
            return response()->json([
                'message' => 'Um ou mais produtos não estão disponíveis.'
            ], 422);
        }

        // 3. Calcular os valores usando os preços do banco
        $subtotal = 0;

        $itensPedido = [];

        foreach ($dados['itens'] as $item) {

            $produto = $produtos->get($item['produto_id']);
            $quantidade = (int) $item['quantidade'];
            $preco = (float) $produto->preco;

            $totalProduto = round($preco * $quantidade, 2);

            $subtotal += $totalProduto;

            $itensPedido[] = [
                'produto_id' => $produto->id,
                'nome_produto' => $produto->nome,
                'preco_produto' => $preco,
                'quantidade_produto' => $quantidade,
                'total_produto' => $totalProduto,
            ];
        }

        $subtotal = round($subtotal, 2);

        // Frete grátis a partir de R$ 150,00
        $envio = $subtotal >= 150 ? 0 : 14.90;

        $total = round($subtotal + $envio, 2);

        // 4. Salvar pedido e itens no banco
        $pedido = DB::transaction(function () use (
            $dados,
            $subtotal,
            $envio,
            $total,
            $itensPedido
        ) {

            $pedido = Pedido::create([
                'nome_cliente' => $dados['nome_cliente'],
                'email_cliente' => $dados['email_cliente'],
                'subtotal' => $subtotal,
                'envio' => $envio,
                'total' => $total,
                'status' => 'pendente',
            ]);

            foreach ($itensPedido as $item) {
                $pedido->produtos()->create($item);
            }

            return $pedido;
        });

        // 5. Retornar os dados do pedido
        return response()->json([
            'message' => 'Pedido criado com sucesso.',
            'pedido_id' => $pedido->id,
            'status' => $pedido->status,
            'subtotal' => $pedido->subtotal,
            'envio' => $pedido->envio,
            'total' => $pedido->total,
        ], 201);
    }
}
