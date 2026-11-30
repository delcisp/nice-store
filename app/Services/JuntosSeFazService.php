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
        $baseUrl = config('services.juntos_sefaz.base_url');
        $token = config('services.juntos_sefaz.token');

        if (
            !is_string($baseUrl) ||
            !is_string($token) ||
            trim($baseUrl) === '' ||
            trim($token) === ''
        ) {
            throw new RuntimeException(
                'As configurações do gateway Juntos Se Faz não foram definidas.'
            );
        }

        $this->baseUrl = rtrim($baseUrl, '/');
        $this->token = $token;
    }


    protected function client()
    {
        return Http::baseUrl($this->baseUrl)
            ->withToken($this->token)
            ->acceptJson()
            ->asJson()
            ->connectTimeout(10)
            ->timeout(30);
    }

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
                empty($resultado['pix_code']) ||
                ($resultado['reference'] ?? null) !== $dados['referencia'] ||
                $resultado['status'] !== 'pending'
            ) {
                Log::error('Resposta inválida ao criar PIX', [
                    'has_id' => is_array($resultado) && !empty($resultado['id']),
                    'has_status' => is_array($resultado) && !empty($resultado['status']),
                    'has_pix_code' => is_array($resultado) && !empty($resultado['pix_code']),
                    'reference_matches' => is_array($resultado)
                        && ($resultado['reference'] ?? null) === $dados['referencia'],
                ]);

                throw new RuntimeException(
                    'O gateway retornou uma resposta inválida.'
                );
            }

            return $resultado;

        } catch (ConnectionException $e) {

            Log::error('Falha de conexão com Juntos Se Faz', [
                'exception' => get_class($e),
            ]);

            throw new RuntimeException(
                'Não foi possível conectar ao gateway de pagamento.'
            );

        } catch (RuntimeException $e) {

            throw $e;

        } catch (\Throwable $e) {

            Log::error('Erro inesperado no Juntos Se Faz', [
                'exception' => get_class($e),
            ]);

            throw new RuntimeException(
                'Ocorreu um erro ao solicitar o pagamento PIX.'
            );
        }
    }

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
                ]);

                throw new RuntimeException(
                    'Não foi possível consultar o pagamento PIX.'
                );
            }

            $resultado = $response->json();

            if (
                !is_array($resultado) ||
                ($resultado['id'] ?? null) !== $id ||
                empty($resultado['status'])
            ) {
                throw new RuntimeException(
                    'O gateway retornou uma resposta inválida na consulta.'
                );
            }

            return $resultado;

        } catch (ConnectionException $e) {

            Log::error('Falha de conexão ao consultar PIX', [
                'pix_id' => $id,
                'exception' => get_class($e),
            ]);

            throw new RuntimeException(
                'Não foi possível conectar ao gateway de pagamento.'
            );

        } catch (RuntimeException $e) {

            throw $e;

        } catch (\Throwable $e) {

            Log::error('Erro inesperado ao consultar PIX', [
                'pix_id' => $id,
                'exception' => get_class($e),
            ]);

            throw new RuntimeException(
                'Ocorreu um erro ao consultar o pagamento PIX.'
            );
        }
    }
    public function aprovarPix(string $id): array
    {
        try {

            $response = $this->client()->post(
                '/pix/' . rawurlencode($id) . '/approve',
                ['reason' => 'Aprovacao simulada para teste do NiceStore']
            );

            if (!$response->successful()) {

                Log::error('Erro ao aprovar PIX no Juntos Se Faz', [
                    'status_code' => $response->status(),
                    'pix_id' => $id,
                ]);

                throw new RuntimeException(
                    'Não foi possível simular a aprovação do PIX.'
                );
            }

            $resultado = $response->json();

            if (
                !is_array($resultado) ||
                ($resultado['id'] ?? null) !== $id ||
                ($resultado['status'] ?? null) !== 'approved'
            ) {
                throw new RuntimeException(
                    'O gateway não retornou uma aprovação válida.'
                );
            }

            return $resultado;

        } catch (ConnectionException $e) {

            Log::error('Falha de conexão ao aprovar PIX', [
                'pix_id' => $id,
                'exception' => get_class($e),
            ]);

            throw new RuntimeException(
                'Não foi possível conectar ao gateway de pagamento.'
            );

        } catch (RuntimeException $e) {

            throw $e;

        } catch (\Throwable $e) {

            Log::error('Erro inesperado ao aprovar PIX', [
                'pix_id' => $id,
                'exception' => get_class($e),
            ]);

            throw new RuntimeException(
                'Ocorreu um erro ao aprovar o pagamento PIX.'
            );
        }
    }

    public function recusarPix(string $id): array
    {
        try {

            $response = $this->client()->post(
                '/pix/' . rawurlencode($id) . '/decline',
                ['reason' => 'Recusa simulada para teste do NiceStore']
            );

            if (!$response->successful()) {

                Log::error('Erro ao recusar PIX no Juntos Se Faz', [
                    'status_code' => $response->status(),
                    'pix_id' => $id,
                ]);

                throw new RuntimeException(
                    'Não foi possível simular a recusa do PIX.'
                );
            }

            $resultado = $response->json();

            if (
                !is_array($resultado) ||
                ($resultado['id'] ?? null) !== $id ||
                ($resultado['status'] ?? null) !== 'declined'
            ) {
                throw new RuntimeException(
                    'O gateway não retornou uma recusa válida.'
                );
            }

            return $resultado;

        } catch (ConnectionException $e) {

            Log::error('Falha de conexão ao recusar PIX', [
                'pix_id' => $id,
                'exception' => get_class($e),
            ]);

            throw new RuntimeException(
                'Não foi possível conectar ao gateway de pagamento.'
            );

        } catch (RuntimeException $e) {

            throw $e;

        } catch (\Throwable $e) {

            Log::error('Erro inesperado ao recusar PIX', [
                'pix_id' => $id,
                'exception' => get_class($e),
            ]);

            throw new RuntimeException(
                'Ocorreu um erro ao recusar o pagamento PIX.'
            );
        }
    }
}
