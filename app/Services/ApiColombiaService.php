<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ApiColombiaService
{
    private const BASE_URL = 'https://api-colombia.com/api/v1';

    /**
     * Consulta la lista de departamentos desde API Colombia con caché y tolerancia a fallos.
     *
     * @return array{ok: bool, data: array<int, mixed>, message?: string}
     */
    public function obtenerDepartamentos(): array
    {
        try {
            $departamentos = Cache::remember('api_colombia.departamentos', now()->addHours(12), function () {
                $response = Http::baseUrl(self::BASE_URL)
                    ->acceptJson()
                    ->timeout(5)
                    ->retry(2, 200, function (Throwable $exception) {
                        return $exception instanceof RequestException
                            || $exception instanceof ConnectionException;
                    })
                    ->get('/Department');

                if ($response->failed()) {
                    throw new RequestException($response);
                }

                $json = $response->json();

                if (! is_array($json)) {
                    throw new \RuntimeException('Respuesta inesperada de API Colombia al consultar departamentos.');
                }

                return $json;
            });

            return [
                'ok'   => true,
                'data' => $departamentos,
            ];
        } catch (Throwable $e) {
            report($e);
            Log::error('Error consultando API Colombia (departamentos)', [
                'servicio' => 'ApiColombiaService',
                'error'    => $e->getMessage(),
            ]);

            return [
                'ok'      => false,
                'data'    => [],
                'message' => 'El servicio externo de departamentos no está disponible en este momento.',
            ];
        }
    }
}