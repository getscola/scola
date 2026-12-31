<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Infra\CheckDatabaseHealth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class HealthCheckController extends Controller
{
    public function __invoke(Request $request, CheckDatabaseHealth $checkDatabaseHealth): JsonResponse
    {
        $expectedToken = config('services.health_check_token');
        $providedToken = $request->bearerToken() ?? $request->header('X-Health-Token');

        if (
            ! is_string($expectedToken)
            || $expectedToken === ''
            || ! is_string($providedToken)
            || $providedToken === ''
            || ! hash_equals($expectedToken, $providedToken)
        ) {
            return response()->json(['status' => 'forbidden'], 403);
        }

        try {
            $checkDatabaseHealth->execute();
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'error',
                'database' => 'unavailable',
            ], 503);
        }

        return response()->json([
            'status' => 'ok',
            'database' => 'ok',
        ]);
    }
}
