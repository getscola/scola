<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthCheckController extends Controller
{
    public function __invoke(Request $request): JsonResponse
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
            DB::select('SELECT 1');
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
