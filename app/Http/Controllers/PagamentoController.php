<?php

namespace App\Http\Controllers;

use App\Services\JuntosSeFazService;
use App\Models\Pagamento;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use RuntimeException;

class PagamentoController extends Controller
{

    public function show(Pagamento $pagamento): View
    {
        $pagamento->load([
            'pedido.produtos.catalogoProduto'
        ]);

        $pedido = $pagamento->pedido;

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
        $statusUrl = URL::temporarySignedRoute(
            'pagamento.status',
            now()->addHour(),
            ['pagamento' => $pagamento->id]
        );

        return view('pagamento', [
            'pedido' => $dadosPedido,
            'statusUrl' => $statusUrl,
        ]);
    }

    public function status(Pagamento $pagamento): JsonResponse
    {
        $pagamento->refresh();

        $estado = match ($pagamento->status) {
            'approved' => 'paid',

            'declined' => 'declined',

            'expired', 'cancelled', 'canceled', 'failed' => 'expired',

            default => 'pending',
        };

        return response()->json([
            'status' => $pagamento->status,
            'state' => $estado,
            'message' => match ($estado) {
                'paid' => 'Pagamento confirmado!',
                'declined' => 'Pagamento recusado.',
                'expired' => 'Pagamento expirado.',
                default => 'Aguardando pagamento.',
            },
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function simularAprovacao(
        Pagamento $pagamento,
        JuntosSeFazService $gateway
    ): JsonResponse {

        abort_unless(app()->environment('local'), 404);

        if ($pagamento->status === 'approved') {
            return response()->json([
                'message' => 'Este pagamento já foi aprovado.',
                'status' => $pagamento->status,
            ]);
        }

        if ($pagamento->status !== 'pending') {
            return response()->json([
                'message' => 'Somente pagamentos pendentes podem ser aprovados.',
                'status' => $pagamento->status,
            ], 422);
        }

        if (empty($pagamento->gateway_pagamento_id)) {
            return response()->json([
                'message' => 'Identificador do pagamento no gateway não encontrado.',
            ], 422);
        }

        try {
            $resposta = $gateway->aprovarPix(
                $pagamento->gateway_pagamento_id
            );

            $pagamentoAtualizado = DB::transaction(function () use ($pagamento, $resposta) {
                $registro = Pagamento::whereKey($pagamento->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($registro->status !== 'pending') {
                    return $registro;
                }

                $registro->update([
                    'status' => 'approved',
                    'gateway_response' => array_merge(
                        $registro->gateway_response ?? [],
                        ['approval' => $resposta]
                    ),
                ]);

                $registro->pedido()->update([
                    'status' => 'aprovado',
                ]);

                return $registro;
            });

            return response()->json([
                'message' => 'Pagamento aprovado com sucesso!',
                'status' => $pagamentoAtualizado->status,
            ]);

        } catch (RuntimeException $e) {
            Log::error('Falha ao simular aprovação do pagamento', [
                'pagamento_id' => $pagamento->id,
                'erro' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }
    }
    public function simularRecusa(
        Pagamento $pagamento,
        JuntosSeFazService $gateway
    ): JsonResponse {
        abort_unless(app()->environment('local'), 404);

        if ($pagamento->status === 'declined') {
            return response()->json([
                'message' => 'Este pagamento já foi recusado.',
                'status' => $pagamento->status,
            ]);
        }

        if ($pagamento->status !== 'pending') {
            return response()->json([
                'message' => 'Somente pagamentos pendentes podem ser recusados.',
                'status' => $pagamento->status,
            ], 422);
        }

        if (empty($pagamento->gateway_pagamento_id)) {
            return response()->json([
                'message' => 'Identificador do pagamento não encontrado.',
            ], 422);
        }

        try {
            $resposta = $gateway->recusarPix(
                $pagamento->gateway_pagamento_id
            );

            DB::transaction(function () use ($pagamento, $resposta) {
                $pagamentoBloqueado = Pagamento::whereKey($pagamento->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($pagamentoBloqueado->status !== 'pending') {
                    return;
                }

                $pagamentoBloqueado->update([
                    'status' => 'declined',
                    'gateway_response' => array_merge(
                        $pagamentoBloqueado->gateway_response ?? [],
                        ['decline' => $resposta]
                    ),
                ]);

                $pagamentoBloqueado->pedido()->update([
                    'status' => 'recusado',
                ]);
            });

            return response()->json([
                'message' => 'Pagamento recusado com sucesso!',
                'status' => $pagamento->fresh()->status,
            ]);

        } catch (RuntimeException $e) {
            Log::error('Falha ao simular recusa do pagamento', [
                'pagamento_id' => $pagamento->id,
                'erro' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }
    }
}
