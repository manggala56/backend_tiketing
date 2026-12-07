<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Kiosk;
use App\Models\KioskLog;
use App\Models\TechnicianSession;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TechnicianController extends Controller
{
    use RespondsWithJson;

    public function auth(Request $request): JsonResponse
    {
        /** @var Kiosk $kiosk */
        $kiosk = $request->attributes->get('kiosk');

        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'pin' => ['required', 'string', 'max:32'],
        ]);

        $identifier = trim($validated['identifier']);

        $user = User::query()
            ->where('role', User::ROLE_TECHNICIAN)
            ->where('airport_id', $kiosk->airport_id)
            ->where('is_active', true)
            ->where(function ($query) use ($identifier): void {
                $query->where('email', $identifier)
                    ->orWhere('employee_code', $identifier);
            })
            ->first();

        if (! $user || ! $user->pin_hash || ! Hash::check($validated['pin'], $user->pin_hash)) {
            return $this->apiError('UNAUTHENTICATED', 'NIP/Email atau PIN teknisi tidak valid.', 401);
        }

        $plainToken = 'klz_tech_'.Str::random(32);
        $ttlSeconds = 900;

        TechnicianSession::create([
            'user_id' => $user->id,
            'kiosk_id' => $kiosk->id,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addSeconds($ttlSeconds),
        ]);

        return $this->apiSuccess([
            'tech_token' => $plainToken,
            'expires_in_seconds' => $ttlSeconds,
            'technician' => [
                'id' => $user->id,
                'name' => $user->name,
                'airport_code' => $kiosk->airport?->code,
            ],
        ], 'Technician authenticated');
    }

    public function updateConfig(Request $request): JsonResponse
    {
        /** @var Kiosk $kiosk */
        $kiosk = $request->attributes->get('kiosk');
        /** @var User $technician */
        $technician = $request->attributes->get('technician');

        $validated = $request->validate([
            'is_maintenance' => ['sometimes', 'boolean'],
            'display_config' => ['sometimes', 'array'],
            'display_config.aspect_ratio' => ['sometimes', 'string', 'in:9:16,4:5,custom'],
            'display_config.ui_scale' => ['sometimes', 'numeric', 'min:0.85', 'max:1.25'],
            'display_config.safe_top_offset' => ['sometimes', 'integer', 'min:0', 'max:200'],
            'display_config.default_locale' => ['sometimes', 'string', 'in:id,en'],
            'display_config.supported_locales' => ['sometimes', 'array', 'min:1'],
            'display_config.supported_locales.*' => ['string', 'in:id,en'],
        ]);

        $currentConfig = array_merge(Kiosk::defaultDisplayConfig(), $kiosk->display_config ?? []);
        $newConfig = isset($validated['display_config'])
            ? array_merge($currentConfig, $validated['display_config'])
            : $currentConfig;

        DB::transaction(function () use ($kiosk, $technician, $validated, $newConfig): void {
            $kiosk->update([
                'is_maintenance' => array_key_exists('is_maintenance', $validated)
                    ? (bool) $validated['is_maintenance']
                    : $kiosk->is_maintenance,
                'display_config' => $newConfig,
                'config_updated_at' => now(),
            ]);

            KioskLog::create([
                'kiosk_id' => $kiosk->id,
                'user_id' => $technician->id,
                'action_type' => 'calibration',
                'notes' => 'Pembaruan konfigurasi layar/perawatan dari Hidden Mode Kiosk.',
                'meta' => [
                    'is_maintenance' => $kiosk->is_maintenance,
                    'display_config' => $newConfig,
                ],
            ]);
        });

        return $this->apiSuccess([
            'device_code' => $kiosk->device_code,
            'is_maintenance' => $kiosk->is_maintenance,
            'display_config' => $newConfig,
        ], 'Kiosk configuration updated');
    }

    public function maintenanceLog(Request $request): JsonResponse
    {
        /** @var Kiosk $kiosk */
        $kiosk = $request->attributes->get('kiosk');
        /** @var User $technician */
        $technician = $request->attributes->get('technician');

        $validated = $request->validate([
            'action_type' => ['required', 'string', 'in:refill_paper,calibration,repair,error'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $timezone = $kiosk->airport?->timezone ?? config('app.timezone', 'Asia/Jakarta');

        $log = DB::transaction(function () use ($kiosk, $technician, $validated): KioskLog {
            $log = KioskLog::create([
                'kiosk_id' => $kiosk->id,
                'user_id' => $technician->id,
                'action_type' => $validated['action_type'],
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($validated['action_type'] === 'refill_paper') {
                $kiosk->update([
                    'paper_remaining_pct' => 100.00,
                    'printer_status' => 'ok',
                ]);
            }

            return $log;
        });

        return $this->apiSuccess([
            'log_id' => $log->id,
            'action_type' => $log->action_type,
            'paper_remaining_pct' => (int) round((float) $kiosk->fresh()->paper_remaining_pct),
            'recorded_at' => $log->created_at->copy()->setTimezone($timezone)->toIso8601String(),
        ], 'Maintenance log saved', 201);
    }
}
