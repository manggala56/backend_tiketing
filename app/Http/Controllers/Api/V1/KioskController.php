<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BusRoute;
use App\Models\Kiosk;
use App\Models\Schedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KioskController extends Controller
{
    use RespondsWithJson;

    public function bootstrap(Request $request): JsonResponse
    {
        /** @var Kiosk $kiosk */
        $kiosk = $request->attributes->get('kiosk');
        $airport = $kiosk->airport;
        $timezone = $airport->timezone ?? config('app.timezone', 'Asia/Jakarta');
        $appTz = config('app.timezone', 'Asia/Jakarta');
        $nowLocal = now($timezone);
        $endOfTodayApp = $nowLocal->copy()->endOfDay()->setTimezone($appTz);
        $nowApp = now($appTz);

        $popularRoutes = BusRoute::query()
            ->where('airport_id', $airport->id)
            ->where('is_active', true)
            ->where('is_popular', true)
            ->orderBy('destination_name')
            ->get()
            ->map(function (BusRoute $route) use ($airport, $nowApp, $endOfTodayApp): array {
                $startingPrice = Schedule::query()
                    ->where('airport_id', $airport->id)
                    ->where('route_id', $route->id)
                    ->where('status', 'scheduled')
                    ->where('available_quota', '>', 0)
                    ->where('departure_time', '>', $nowApp)
                    ->where('departure_time', '<=', $endOfTodayApp)
                    ->min('price');

                if ($startingPrice === null) {
                    $startingPrice = Schedule::query()
                        ->where('airport_id', $airport->id)
                        ->where('route_id', $route->id)
                        ->where('status', 'scheduled')
                        ->where('departure_time', '>', $nowApp)
                        ->min('price');
                }

                return [
                    'id' => $route->id,
                    'destination_name' => $route->destination_name,
                    'destination_area' => $route->destination_area,
                    'estimated_minutes' => $route->estimated_minutes,
                    'starting_price' => $startingPrice !== null ? (int) $startingPrice : 0,
                ];
            })
            ->values();

        $displayConfig = array_merge(
            Kiosk::defaultDisplayConfig(),
            $kiosk->display_config ?? []
        );

        return $this->apiSuccess([
            'kiosk' => [
                'device_code' => $kiosk->device_code,
                'is_maintenance' => $kiosk->is_maintenance,
                'airport' => [
                    'id' => $airport->id,
                    'code' => $airport->code,
                    'name' => $airport->name,
                    'timezone' => $timezone,
                ],
                'terminal_zone' => $kiosk->terminal_zone,
                'display_config' => $displayConfig,
            ],
            'popular_routes' => $popularRoutes,
            'server_time' => $nowLocal->toIso8601String(),
        ], 'Bootstrap loaded');
    }

    public function heartbeat(Request $request): JsonResponse
    {
        /** @var Kiosk $kiosk */
        $kiosk = $request->attributes->get('kiosk');

        $validated = $request->validate([
            'printer_status' => ['required', 'string', 'in:ok,low_paper,error,unknown'],
            'edc_status' => ['required', 'string', 'in:ok,error,unknown'],
            'paper_remaining_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'app_version' => ['nullable', 'string', 'max:32'],
        ]);

        $paperPct = (float) $validated['paper_remaining_pct'];
        $printerStatus = $validated['printer_status'];
        if ($printerStatus === 'ok' && $paperPct < 20) {
            $printerStatus = 'low_paper';
        }

        $kiosk->update([
            'printer_status' => $printerStatus,
            'edc_status' => $validated['edc_status'],
            'paper_remaining_pct' => $paperPct,
            'app_version' => $validated['app_version'] ?? $kiosk->app_version,
            'last_heartbeat_at' => now(),
        ]);

        $timezone = $kiosk->airport?->timezone ?? config('app.timezone', 'Asia/Jakarta');

        return $this->apiSuccess([
            'is_maintenance' => $kiosk->is_maintenance,
            'config_updated_at' => $kiosk->config_updated_at?->copy()->setTimezone($timezone)->toIso8601String(),
        ], 'Heartbeat recorded');
    }
}
