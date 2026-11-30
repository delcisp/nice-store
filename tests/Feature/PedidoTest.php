<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\CatalogoProduto;
use App\Services\JuntosSeFazService;
use App\Models\Pedido;
use App\Models\Pagamento;
use App\Http\Middleware\VerifyCsrfToken;
use Mockery;

class PedidoTest extends TestCase
{
    use RefreshDatabase;

    protected function criarProduto(float $preco = 100.00): CatalogoProduto
    {
        return CatalogoProduto::create([
            'nome' => 'Produto de teste',
            'descricao' => 'Descrição do produto',
            'preco' => $preco,
            'categoria' => 'Teste',
            'ativo' => true,
        ]);
    }

    public function test_cria_pedido_com_sucesso(): void
    {
        $produto = $this->criarProduto(100.00);

        $gateway = Mockery::mock(JuntosSeFazService::class);

        $gateway->shouldReceive('criarPix')
            ->once()
            ->andReturnUsing(function ($dados) {
                return [
                    'id' => 'pix_teste_123',
                    'status' => 'pending',
                    'pix_code' => '000201010212',
                    'reference' => $dados['referencia'],
                ];
            });

        $this->app->instance(JuntosSeFazService::class, $gateway);

        $response = $this->postJson('/pedidos', [
            'nome_cliente' => 'Cliente Teste',
            'email_cliente' => 'cliente@teste.com',
            'itens' => [
                [
                    'produto_id' => $produto->id,
                    'quantidade' => 1,
                ],
            ],
        ]);

        $response->assertCreated()
            ->assertJson([
                'message' => 'Pedido criado e PIX gerado com sucesso.',
                'status' => 'pending',
            ]);

        $this->assertDatabaseHas('pedidos', [
            'nome_cliente' => 'Cliente Teste',
            'subtotal' => 100.00,
            'envio' => 14.90,
            'total' => 114.90,
        ]);

        $this->assertDatabaseHas('pagamentos', [
            'gateway_pagamento_id' => 'pix_teste_123',
            'status' => 'pending',
            'valor' => 114.90,
        ]);

        $this->assertDatabaseHas('produtos', [
            'produto_id' => $produto->id,
            'quantidade_produto' => 1,
            'total_produto' => 100.00,
        ]);
    }

    public function test_aplica_frete_gratis_para_pedidos_a_partir_de_150_reais(): void
    {
        $produto = $this->criarProduto(150.00);

        $gateway = Mockery::mock(JuntosSeFazService::class);

        $gateway->shouldReceive('criarPix')
            ->once()
            ->andReturnUsing(function ($dados) {
                return [
                    'id' => 'pix_teste_456',
                    'status' => 'pending',
                    'pix_code' => '000201010212',
                    'reference' => $dados['referencia'],
                ];
            });

        $this->app->instance(JuntosSeFazService::class, $gateway);

        $response = $this->postJson('/pedidos', [
            'nome_cliente' => 'Cliente Teste',
            'email_cliente' => 'cliente@teste.com',
            'itens' => [
                [
                    'produto_id' => $produto->id,
                    'quantidade' => 1,
                ],
            ],
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('pedidos', [
            'subtotal' => 150.00,
            'envio' => 0.00,
            'total' => 150.00,
        ]);
    }
    public function test_impede_pedido_sem_itens(): void
    {
        $response = $this->postJson('/pedidos', [
            'nome_cliente' => 'Cliente Teste',
            'email_cliente' => 'cliente@teste.com',
            'itens' => [],
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('itens');
    }

    public function test_impede_quantidade_igual_a_zero(): void
    {
        $produto = $this->criarProduto(100.00);

        $response = $this->postJson('/pedidos', [
            'nome_cliente' => 'Cliente Teste',
            'email_cliente' => 'cliente@teste.com',
            'itens' => [
                [
                    'produto_id' => $produto->id,
                    'quantidade' => 0,
                ],
            ],
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('itens.0.quantidade');
    }

    public function test_impede_produto_inexistente(): void
    {
        $response = $this->postJson('/pedidos', [
            'nome_cliente' => 'Cliente Teste',
            'email_cliente' => 'cliente@teste.com',
            'itens' => [
                [
                    'produto_id' => 999999,
                    'quantidade' => 1,
                ],
            ],
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('itens.0.produto_id');
    }

    public function test_ignora_preco_enviado_pelo_frontend(): void
    {
        $produto = $this->criarProduto(100.00);

        $gateway = Mockery::mock(JuntosSeFazService::class);

        $gateway->shouldReceive('criarPix')
            ->once()
            ->andReturnUsing(function ($dados) {
                return [
                    'id' => 'pix_teste_789',
                    'status' => 'pending',
                    'pix_code' => '000201010212',
                    'reference' => $dados['referencia'],
                ];
            });

        $this->app->instance(JuntosSeFazService::class, $gateway);

        $response = $this->postJson('/pedidos', [
            'nome_cliente' => 'Cliente Teste',
            'email_cliente' => 'cliente@teste.com',
            'itens' => [
                [
                    'produto_id' => $produto->id,
                    'quantidade' => 1,
                    'preco' => 1.00,
                ],
            ],
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('pedidos', [
            'subtotal' => 100.00,
            'total' => 114.90,
        ]);
    }
    public function test_impede_compra_de_produto_inativo(): void
    {
        $produto = $this->criarProduto(100.00);

        $produto->update(['ativo' => false]);

        $gateway = Mockery::mock(JuntosSeFazService::class);

        $gateway->shouldNotReceive('criarPix');

        $this->app->instance(JuntosSeFazService::class, $gateway);

        $response = $this->postJson('/pedidos', [
            'nome_cliente' => 'Cliente Teste',
            'email_cliente' => 'cliente@teste.com',
            'itens' => [
                [
                    'produto_id' => $produto->id,
                    'quantidade' => 1,
                ],
            ],
        ]);

        $response->assertUnprocessable()
            ->assertJson([
                'message' => 'Um ou mais produtos não estão disponíveis.',
            ]);

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_registra_falha_quando_gateway_nao_consegue_gerar_pix(): void
    {
        $produto = $this->criarProduto(100.00);

        $gateway = Mockery::mock(JuntosSeFazService::class);

        $gateway->shouldReceive('criarPix')
            ->once()
            ->andThrow(new \RuntimeException('Falha simulada no gateway'));

        $this->app->instance(JuntosSeFazService::class, $gateway);

        $response = $this->postJson('/pedidos', [
            'nome_cliente' => 'Cliente Teste',
            'email_cliente' => 'cliente@teste.com',
            'itens' => [
                [
                    'produto_id' => $produto->id,
                    'quantidade' => 1,
                ],
            ],
        ]);

        $response->assertStatus(502)
            ->assertJson([
                'message' => 'Não foi possível gerar o PIX. Tente novamente.',
                'status' => 'failed',
            ]);

        $this->assertDatabaseHas('pedidos', [
            'nome_cliente' => 'Cliente Teste',
            'status' => 'falha_pagamento',
        ]);

        $this->assertDatabaseHas('pagamentos', [
            'status' => 'failed',
            'valor' => 114.90,
        ]);
    }
    private function criarPagamentoPendente(): Pagamento
    {
        $pedido = Pedido::create([
            'nome_cliente' => 'Cliente Teste',
            'email_cliente' => 'cliente@teste.com',
            'subtotal' => 100.00,
            'envio' => 14.90,
            'total' => 114.90,
            'status' => 'pendente',
        ]);

        return Pagamento::create([
            'pedido_id' => $pedido->id,
            'gateway' => 'juntos_se_faz',
            'gateway_pagamento_id' => 'pix_teste_123',
            'referencia' => 'NS-PEDIDO-TESTE',
            'valor' => 114.90,
            'status' => 'pending',
            'pix_code' => '000201010212',
        ]);
    }
    public function test_aprova_pagamento_pendente(): void
    {
        $this->app['env'] = 'local';

        $this->withoutMiddleware(VerifyCsrfToken::class);


        $pagamento = $this->criarPagamentoPendente();

        $gateway = Mockery::mock(JuntosSeFazService::class);

        $gateway->shouldReceive('aprovarPix')
            ->once()
            ->with('pix_teste_123')
            ->andReturn([
                'id' => 'pix_teste_123',
                'status' => 'approved',
            ]);

        $this->app->instance(JuntosSeFazService::class, $gateway);

        $response = $this->postJson(
            "/pagamentos/{$pagamento->id}/simular-aprovacao"
        );

        $response->assertOk()
            ->assertJson([
                'message' => 'Pagamento aprovado com sucesso!',
                'status' => 'approved',
            ]);

        $this->assertDatabaseHas('pagamentos', [
            'id' => $pagamento->id,
            'status' => 'approved',
        ]);

        $this->assertDatabaseHas('pedidos', [
            'id' => $pagamento->pedido_id,
            'status' => 'aprovado',
        ]);
    }
    public function test_recusa_pagamento_pendente(): void
    {
        $this->app['env'] = 'local';

        $this->withoutMiddleware(VerifyCsrfToken::class);

        $pagamento = $this->criarPagamentoPendente();

        $gateway = Mockery::mock(JuntosSeFazService::class);

        $gateway->shouldReceive('recusarPix')
            ->once()
            ->with('pix_teste_123')
            ->andReturn([
                'id' => 'pix_teste_123',
                'status' => 'declined',
            ]);

        $this->app->instance(JuntosSeFazService::class, $gateway);

        $response = $this->postJson(
            "/pagamentos/{$pagamento->id}/simular-recusa"
        );

        $response->assertOk()
            ->assertJson([
                'message' => 'Pagamento recusado com sucesso!',
                'status' => 'declined',
            ]);

        $this->assertDatabaseHas('pagamentos', [
            'id' => $pagamento->id,
            'status' => 'declined',
        ]);

        $this->assertDatabaseHas('pedidos', [
            'id' => $pagamento->pedido_id,
            'status' => 'recusado',
        ]);
    }
public function test_consulta_status_dos_pagamentos(): void
{
    $estados = [
        'pending' => 'pending',
        'approved' => 'paid',
        'declined' => 'declined',
    ];

    foreach ($estados as $status => $estadoEsperado) {
        $pagamento = $this->criarPagamentoPendente();

        $pagamento->update([
            'status' => $status,
        ]);

        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'pagamento.status',
            now()->addMinutes(10),
            ['pagamento' => $pagamento->id]
        );

        $response = $this->getJson($url);

        $response->assertOk()
            ->assertJson([
                'status' => $status,
                'state' => $estadoEsperado,
            ])
            ->assertHeader('Cache-Control', 'must-revalidate, no-cache, no-store, private');
    }
}
public function test_impede_aprovacao_de_pagamento_ja_aprovado(): void
{
    $this->app['env'] = 'local';

    $this->withoutMiddleware(VerifyCsrfToken::class);

    $pagamento = $this->criarPagamentoPendente();

    $pagamento->update([
        'status' => 'approved',
    ]);

    $gateway = Mockery::mock(JuntosSeFazService::class);

    $gateway->shouldNotReceive('aprovarPix');

    $this->app->instance(JuntosSeFazService::class, $gateway);

    $response = $this->postJson(
        "/pagamentos/{$pagamento->id}/simular-aprovacao"
    );

    $response->assertOk()
        ->assertJson([
            'message' => 'Este pagamento já foi aprovado.',
            'status' => 'approved',
        ]);
}
public function test_impede_recusa_de_pagamento_ja_recusado(): void
{
    $this->app['env'] = 'local';

    $this->withoutMiddleware(VerifyCsrfToken::class);

    $pagamento = $this->criarPagamentoPendente();

    $pagamento->update([
        'status' => 'declined',
    ]);

    $gateway = Mockery::mock(JuntosSeFazService::class);

    $gateway->shouldNotReceive('recusarPix');

    $this->app->instance(JuntosSeFazService::class, $gateway);

    $response = $this->postJson(
        "/pagamentos/{$pagamento->id}/simular-recusa"
    );

    $response->assertOk()
        ->assertJson([
            'message' => 'Este pagamento já foi recusado.',
            'status' => 'declined',
        ]);
}

    public function test_impede_simulacao_sem_identificador_do_gateway(): void
{
    $this->app['env'] = 'local';

    $this->withoutMiddleware(VerifyCsrfToken::class);

    $pagamento = $this->criarPagamentoPendente();

    $pagamento->update([
        'gateway_pagamento_id' => null,
    ]);

    $gateway = Mockery::mock(JuntosSeFazService::class);

    $gateway->shouldNotReceive('aprovarPix');
    $gateway->shouldNotReceive('recusarPix');

    $this->app->instance(JuntosSeFazService::class, $gateway);

    $aprovacao = $this->postJson(
        "/pagamentos/{$pagamento->id}/simular-aprovacao"
    );

    $aprovacao->assertUnprocessable()
        ->assertJson([
            'message' => 'Identificador do pagamento no gateway não encontrado.',
        ]);

    $recusa = $this->postJson(
        "/pagamentos/{$pagamento->id}/simular-recusa"
    );

    $recusa->assertUnprocessable()
        ->assertJson([
            'message' => 'Identificador do pagamento não encontrado.',
        ]);
}
public function test_bloqueia_simulacoes_fora_do_ambiente_local(): void
{
    $this->app['env'] = 'testing';

    $pagamento = $this->criarPagamentoPendente();

    $gateway = Mockery::mock(JuntosSeFazService::class);

    $gateway->shouldNotReceive('aprovarPix');
    $gateway->shouldNotReceive('recusarPix');

    $this->app->instance(JuntosSeFazService::class, $gateway);

    $aprovacao = $this->postJson(
        "/pagamentos/{$pagamento->id}/simular-aprovacao"
    );

    $aprovacao->assertNotFound();

    $recusa = $this->postJson(
        "/pagamentos/{$pagamento->id}/simular-recusa"
    );

    $recusa->assertNotFound();

    $this->assertDatabaseHas('pagamentos', [
        'id' => $pagamento->id,
        'status' => 'pending',
    ]);
}
}
