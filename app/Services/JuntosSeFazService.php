<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\ConnectionException;
use RuntimeException;

class JuntosSeFazService
{
    protected string $baseUrl;
    protected string $token;

    public function __construct()
    {
        $this->baseUrl = rtrim(
            config('services.juntos_sefaz.base_url'),
            '/'
        );

        $this->token = config('services.juntos_sefaz.token');

        if (empty($this->baseUrl) || empty($this->token)) {
            throw new RuntimeException(
                'As configurações do gateway Juntos Se Faz não foram definidas.'
            );
        }
    }

    /**
     * Configura o cliente HTTP para comunicação com o gateway.
     */
    protected function client()
    {
        return Http::baseUrl($this->baseUrl)
            ->withToken($this->token)
            ->acceptJson()
            ->asJson()
            ->timeout(30);
    }

    /**
     * Cria uma cobrança PIX no gateway Juntos Se Faz.
     */
    public function criarPix(array $dados): array
    {
        try {

            $response = $this->client()->post('/pix', [
                'amount' => $dados['valor'],
                'currency' => 'BRL',
                'reference' => $dados['referencia'],
                'method' => 'pix',
            ]);

            if (!$response->successful()) {

                Log::error('Erro ao criar PIX no Juntos Se Faz', [
                    'status_code' => $response->status(),
                    'response' => $response->json(),
                ]);

                throw new RuntimeException(
                    'O gateway não conseguiu gerar a cobrança PIX.'
                );
            }

            $resultado = $response->json();

            if (
                !is_array($resultado) ||
                empty($resultado['id']) ||
                empty($resultado['status']) ||
                empty($resultado['pix_code'])
            ) {
                Log::error('Resposta inválida ao criar PIX', [
                    'response' => $resultado,
                ]);

                throw new RuntimeException(
                    'O gateway retornou uma resposta inválida.'
                );
            }

            return $resultado;

        } catch (ConnectionException $e) {

            Log::error('Falha de conexão com Juntos Se Faz', [
                'message' => $e->getMessage(),
            ]);

            throw new RuntimeException(
                'Não foi possível conectar ao gateway de pagamento.'
            );

        } catch (RuntimeException $e) {

            throw $e;

        } catch (\Throwable $e) {

            Log::error('Erro inesperado no Juntos Se Faz', [
                'message' => $e->getMessage(),
            ]);

            throw new RuntimeException(
                'Ocorreu um erro ao solicitar o pagamento PIX.'
            );
        }
    }

    /**
     * Consulta um PIX pelo identificador retornado pelo gateway.
     */
    public function consultarPix(string $id): array
    {
        try {

            $response = $this->client()->get(
                '/pix/' . rawurlencode($id)
            );

            if (!$response->successful()) {

                Log::error('Erro ao consultar PIX no Juntos Se Faz', [
                    'status_code' => $response->status(),
                    'pix_id' => $id,
                    'response' => $response->json(),
                ]);

                throw new RuntimeException(
                    'Não foi possível consultar o pagamento PIX.'
                );
            }

            $resultado = $response->json();

            if (!is_array($resultado) || empty($resultado['id'])) {
                throw new RuntimeException(
                    'O gateway retornou uma resposta inválida na consulta.'
                );
            }

            return $resultado;

        } catch (ConnectionException $e) {

            Log::error('Falha de conexão ao consultar PIX', [
                'pix_id' => $id,
                'message' => $e->getMessage(),
            ]);

            throw new RuntimeException(
                'Não foi possível conectar ao gateway de pagamento.'
            );

        } catch (RuntimeException $e) {

            throw $e;

        } catch (\Throwable $e) {

            Log::error('Erro inesperado ao consultar PIX', [
                'pix_id' => $id,
                'message' => $e->getMessage(),
            ]);

            throw new RuntimeException(
                'Ocorreu um erro ao consultar o pagamento PIX.'
            );
        }
    }
}
