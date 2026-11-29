<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ApiColombiaService
{
    public function obtenerDepartamentos(): array
    {
        return Cache::remember('api_colombia.departamentos', now()->addHours(12), function () {
            try {
                $response = Http::baseUrl('https://api-colombia.com/api/v1')
                    ->timeout(5)
                    ->retry(2, 200)
                    ->acceptJson()
                    ->get('/Department');

                if ($response->failed()) {
                    Log::error('Error consultando API Colombia (departamentos)', [
                        'status' => $response->status(),
                        'body'   => $response->body(),
                    ]);

                    return [
                        'ok'   => false,
                        'data' => [],
                    ];
                }

                return [
                    'ok'   => true,
                    'data' => $response->json() ?? [],
                ];
            } catch (Throwable $e) {
                report($e);
                Log::error('Excepción al consumir API Colombia (departamentos)', [
                    'error' => $e->getMessage(),
                ]);

                return [
                    'ok'   => false,
                    'data' => [],
                ];
            }
        });
    }
}