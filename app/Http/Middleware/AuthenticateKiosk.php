<?php

namespace App\Http\Middleware;

use App\Models\Kiosk;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateKiosk
{
    public function handle(Request $request, Closure $next): Response
    {
        $deviceCode = (string) $request->header('X-Kiosk-Code', '');
        $bearerToken = (string) $request->bearerToken();

        if ($deviceCode === '' || $bearerToken === '') {
            return $this->unauthenticatedResponse();
        }

        $kiosk = Kiosk::with('airport')
            ->where('device_code', $deviceCode)
            ->first();

        if (! $kiosk || ! $kiosk->airport?->is_active) {
            return $this->unauthenticatedResponse();
        }

        $tokenHash = hash('sha256', $bearerToken);

        if (! hash_equals($kiosk->api_token_hash, $tokenHash)) {
            return $this->unauthenticatedResponse();
        }

        $request->attributes->set('kiosk', $kiosk);

        return $next($request);
    }

    private function unauthenticatedResponse(): Response
    {
        return response()->json([
            'success' => false,
            'error_code' => 'UNAUTHENTICATED',
            'message' => 'Token perangkat tidak valid atau X-Kiosk-Code tidak cocok.',
            'errors' => null,
        ], 401);
    }
}
