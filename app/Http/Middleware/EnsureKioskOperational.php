<?php

namespace App\Http\Middleware;

use App\Models\Kiosk;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureKioskOperational
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Kiosk|null $kiosk */
        $kiosk = $request->attributes->get('kiosk');

        if ($kiosk && $kiosk->is_maintenance) {
            return response()->json([
                'success' => false,
                'error_code' => 'MAINTENANCE_MODE',
                'message' => 'Kiosk sedang dalam mode perawatan.',
                'errors' => null,
            ], 503);
        }

        return $next($request);
    }
}
