<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class OpenMeteoService
{
    private const BASE_URL = 'https://api.open-meteo.com/v1';

    /**
     * Consulta el clima actual por latitud y longitud con caché y manejo controlado de fallos.
     *
     * @return array{ok: bool, data: array<string, mixed>, message?: string}
     */
    public function obtenerClimaActual(float $latitud, float $longitud): array
    {
        $cacheKey = sprintf('open_meteo_clima_%s_%s', $latitud, $longitud);

        try {
            $clima = Cache::remember($cacheKey, now()->addMinutes(15), function () use ($latitud, $longitud) {
                $response = Http::baseUrl(self::BASE_URL)
                    ->acceptJson()
                    ->timeout(5)
                    ->retry(2, 200, function (Throwable $exception) {
                        return $exception instanceof RequestException
                            || $exception instanceof ConnectionException;
                    })
                    ->get('/forecast', [
                        'latitude'        => $latitud,
                        'longitude'       => $longitud,
                        'current_weather' => true,
                    ]);

                if ($response->failed()) {
                    throw new RequestException($response);
                }

                $json = $response->json();

                if (! is_array($json) || ! isset($json['current_weather'])) {
                    throw new \RuntimeException('Respuesta inesperada de Open-Meteo al consultar el clima.');
                }

                return [
                    'latitud'        => $json['latitude'] ?? $latitud,
                    'longitud'       => $json['longitude'] ?? $longitud,
                    'temperatura_c'  => $json['current_weather']['temperature'] ?? null,
                    'viento_kmh'     => $json['current_weather']['windspeed'] ?? null,
                    'codigo_clima'   => $json['current_weather']['weathercode'] ?? null,
                    'hora_medicion'  => $json['current_weather']['time'] ?? null,
                ];
            });

            return [
                'ok'   => true,
                'data' => $clima,
            ];
        } catch (Throwable $e) {
            report($e);
            Log::error('Error al consumir Open-Meteo (clima actual)', [
                'servicio' => 'OpenMeteoService',
                'latitud'  => $latitud,
                'longitud' => $longitud,
                'error'    => $e->getMessage(),
            ]);

            return [
                'ok'      => false,
                'data'    => [],
                'message' => 'El servicio externo de clima no está disponible en este momento.',
            ];
        }
    }
}