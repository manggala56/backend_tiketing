<?php

namespace App\Http\Middleware;

use App\Models\Kiosk;
use App\Models\TechnicianSession;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateTechnician
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Kiosk|null $kiosk */
        $kiosk = $request->attributes->get('kiosk');
        $rawToken = (string) $request->header('X-Technician-Token', '');

        if (! $kiosk || $rawToken === '') {
            return $this->invalidTokenResponse();
        }

        $tokenHash = hash('sha256', $rawToken);

        $session = TechnicianSession::with('user')
            ->where('token_hash', $tokenHash)
            ->where('kiosk_id', $kiosk->id)
            ->where('expires_at', '>', now())
            ->first();

        if (
            ! $session
            || ! $session->user
            || ! $session->user->is_active
            || $session->user->role !== User::ROLE_TECHNICIAN
            || $session->user->airport_id !== $kiosk->airport_id
        ) {
            return $this->invalidTokenResponse();
        }

        $request->attributes->set('technician', $session->user);
        $request->attributes->set('technician_session', $session);

        return $next($request);
    }

    private function invalidTokenResponse(): Response
    {
        return response()->json([
            'success' => false,
            'error_code' => 'TECH_TOKEN_INVALID',
            'message' => 'Token sesi teknisi tidak valid atau sudah kedaluwarsa.',
            'errors' => null,
        ], 403);
    }
}
