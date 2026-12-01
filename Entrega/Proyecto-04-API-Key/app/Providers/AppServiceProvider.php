<?php

namespace App\Providers;

use App\Models\ApiClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('api-key', function (Request $request) {
            /** @var ApiClient|null $client */
            $client = $request->attributes->get('api_client');
            $limit = (int) config('apikey.rate_limit_per_minute', 60);
            $key = $client ? 'api-client:'.$client->id : 'ip:'.$request->ip();

            return Limit::perMinute($limit)
                ->by($key)
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'success' => false,
                        'error_code' => 'RATE_LIMIT_EXCEEDED',
                        'message' => 'Se excedio el limite de peticiones por minuto para esta API Key.',
                    ], Response::HTTP_TOO_MANY_REQUESTS, $headers);
                });
        });
    }
}
