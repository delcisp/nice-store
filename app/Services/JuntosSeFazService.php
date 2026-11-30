<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class JuntosSeFazService
{
    protected string $baseUrl;
    protected string $token;

    public function __construct()
    {
        $this->baseUrl = config('services.juntos_sefaz.base_url');
        $this->token = config('services.juntos_sefaz.token');
    }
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

                throw new Exception(
                    'Não foi possível gerar o PIX. Tente novamente.'
                );
            }

            return $response->json();

        } catch (Exception $e) {
            Log::error('Falha na comunicação com Juntos Se Faz', [
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
