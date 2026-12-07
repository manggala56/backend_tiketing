<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BusRoute;
use App\Models\Kiosk;
use App\Models\Schedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RouteScheduleController extends Controller
{
    use RespondsWithJson;

    public function routes(Request $request): JsonResponse
    {
        /** @var Kiosk $kiosk */
        $kiosk = $request->attributes->get('kiosk');
        $airport = $kiosk->airport;
        $timezone = $airport->timezone ?? config('app.timezone', 'Asia/Jakarta');
        $appTz = config('app.timezone', 'Asia/Jakarta');
        $nowLocal = now($timezone);
        $nowApp = now($appTz);
        $endOfTodayApp = $nowLocal->copy()->endOfDay()->setTimezone($appTz);

        $query = BusRoute::query()
            ->where('airport_id', $airport->id)
            ->where('is_active', true);

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $query->where(function ($sub) use ($needle): void {
                $sub->whereRaw('LOWER(destination_name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(destination_area) LIKE ?', [$needle]);
            });
        }

        $routes = $query
            ->orderByDesc('is_popular')
            ->orderBy('destination_name')
            ->get()
            ->map(function (BusRoute $route) use ($airport, $nowApp, $endOfTodayApp): array {
                $todayBase = Schedule::query()
                    ->where('airport_id', $airport->id)
                    ->where('route_id', $route->id)
                    ->where('status', 'scheduled')
                    ->where('available_quota', '>', 0)
                    ->where('departure_time', '>', $nowApp)
                    ->where('departure_time', '<=', $endOfTodayApp);

                $startingPrice = (clone $todayBase)->min('price');
                $availableCount = (clone $todayBase)->count();

                if ($startingPrice === null) {
                    $startingPrice = Schedule::query()
                        ->where('airport_id', $airport->id)
                        ->where('route_id', $route->id)
                        ->where('status', 'scheduled')
                        ->min('price');
                }

                return [
                    'id' => $route->id,
                    'destination_name' => $route->destination_name,
                    'destination_area' => $route->destination_area,
                    'estimated_minutes' => $route->estimated_minutes,
                    'starting_price' => $startingPrice !== null ? (int) $startingPrice : 0,
                    'available_schedules_today' => $availableCount,
                ];
            })
            ->values();

        return $this->apiSuccess($routes, 'Routes retrieved');
    }

    public function schedules(Request $request): JsonResponse
    {
        /** @var Kiosk $kiosk */
        $kiosk = $request->attributes->get('kiosk');

        $validated = $request->validate([
            'route_id' => ['required', 'integer'],
            'pax' => ['nullable', 'integer', 'min:1', 'max:5'],
            'class_name' => ['nullable', 'string', 'max:64'],
        ]);

        $route = BusRoute::query()
            ->where('id', $validated['route_id'])
            ->where('airport_id', $kiosk->airport_id)
            ->where('is_active', true)
            ->first();

        if (! $route) {
            return $this->apiError('RESOURCE_NOT_FOUND', 'Rute tidak ditemukan untuk bandara ini.', 404);
        }

        $pax = (int) ($validated['pax'] ?? 1);
        $timezone = $kiosk->airport?->timezone ?? config('app.timezone', 'Asia/Jakarta');
        $appTz = config('app.timezone', 'Asia/Jakarta');
        $nowLocal = now($timezone);
        $nowApp = now($appTz);
        $endOfTodayApp = $nowLocal->copy()->endOfDay()->setTimezone($appTz);

        $query = Schedule::with(['airportGate', 'busOperator', 'busClass'])
            ->where('airport_id', $kiosk->airport_id)
            ->where('route_id', $route->id)
            ->where('status', 'scheduled')
            ->where('departure_time', '>', $nowApp)
            ->where('departure_time', '<=', $endOfTodayApp)
            ->where('available_quota', '>=', $pax);

        if (! empty($validated['class_name'])) {
            $classNeedle = '%'.mb_strtolower(trim($validated['class_name'])).'%';
            $query->whereHas('busClass', function ($q) use ($classNeedle): void {
                $q->whereRaw('LOWER(name) LIKE ?', [$classNeedle]);
            });
        }

        $schedules = $query
            ->orderBy('departure_time')
            ->get()
            ->map(function (Schedule $schedule) use ($timezone, $nowLocal): array {
                $departureLocal = $schedule->departure_time->copy()->setTimezone($timezone);
                $minutesUntil = max(0, (int) $nowLocal->diffInMinutes($departureLocal, false));

                return [
                    'schedule_id' => $schedule->id,
                    'departure_time' => $departureLocal->toIso8601String(),
                    'departure_label' => $departureLocal->format('H:i'),
                    'minutes_until_departure' => $minutesUntil,
                    'gate' => [
                        'terminal_name' => $schedule->airportGate->terminal_name,
                        'gate_code' => $schedule->airportGate->gate_code,
                    ],
                    'operator' => [
                        'id' => $schedule->busOperator->id,
                        'name' => $schedule->busOperator->name,
                        'code' => $schedule->busOperator->code,
                    ],
                    'bus_class' => [
                        'id' => $schedule->busClass->id,
                        'name' => $schedule->busClass->name,
                        'seat_layout' => $schedule->busClass->seat_layout,
                        'extra_baggage_fee' => $schedule->busClass->extra_baggage_fee,
                    ],
                    'price' => $schedule->price,
                    'available_quota' => $schedule->available_quota,
                ];
            })
            ->values();

        return $this->apiSuccess($schedules, 'Schedules retrieved');
    }
}
