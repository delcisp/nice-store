<?php

namespace App\Http\Controllers;

use App\Models\CatalogoProduto;
use App\Models\Pedido;
use App\Models\Pagamento;
use App\Services\JuntosSeFazService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PedidoController extends Controller
{
    public function store(
        Request $request,
        JuntosSeFazService $gateway
    ) {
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

        // 2. Consultar produtos ativos no banco
        $ids = collect($dados['itens'])->pluck('produto_id');

        $produtos = CatalogoProduto::whereIn('id', $ids)
            ->where('ativo', true)
            ->get()
            ->keyBy('id');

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

        // 5. Criar uma referência única para o gateway
        $referencia = 'NS-PEDIDO-' . $pedido->id . '-' . Str::upper(Str::random(8));

        // 6. Solicitar a cobrança PIX
        try {
            $resposta = $gateway->criarPix([
                'valor' => $total,
                'referencia' => $referencia,
            ]);

            // 7. Salvar a resposta do gateway
            $pagamento = Pagamento::create([
                'pedido_id' => $pedido->id,
                'gateway' => 'juntos_se_faz',
                'gateway_pagamento_id' => $resposta['id'],
                'referencia' => $resposta['reference'],
                'valor' => $total,
                'status' => $resposta['status'],
                'pix_code' => $resposta['pix_code'],
                'gateway_response' => $resposta,
            ]);

            // 8. Retornar o endereço da tela de pagamento
            return response()->json([
                'message' => 'Pedido criado e PIX gerado com sucesso.',
                'pedido_id' => $pedido->id,
                'pagamento_id' => $pagamento->id,
                'status' => $pagamento->status,
                'redirect_url' => route('pagamentos.show', $pagamento->id),
            ], 201);

        } catch (RuntimeException $e) {
            return response()->json([
                'message' => 'O pedido foi registrado, mas não foi possível gerar o PIX. Tente novamente.',
                'pedido_id' => $pedido->id,
            ], 502);
        }
    }
}
