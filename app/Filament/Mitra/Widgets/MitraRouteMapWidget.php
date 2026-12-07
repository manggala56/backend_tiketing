<?php

namespace App\Filament\Mitra\Widgets;

use App\Models\Airport;
use App\Models\Booking;
use App\Models\BusRoute;
use App\Models\Schedule;
use Filament\Widgets\Widget;

class MitraRouteMapWidget extends Widget
{
    protected static string $view = 'filament.widgets.route-network-map';

    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $operatorId = auth()->user()?->bus_operator_id ?? 0;

        $operatorSchedules = Schedule::query()
            ->where('bus_operator_id', $operatorId)
            ->get(['id', 'airport_id', 'route_id', 'price', 'departure_time', 'status']);

        $routeIds = $operatorSchedules->pluck('route_id')->unique()->values();
        $airportIds = $operatorSchedules->pluck('airport_id')->unique()->values();

        $airports = Airport::query()
            ->whereIn('id', $airportIds)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $routes = BusRoute::query()
            ->with('airport')
            ->whereIn('id', $routeIds)
            ->where('is_active', true)
            ->orderBy('destination_name')
            ->get();

        $todaySchedules = $operatorSchedules->filter(
            fn (Schedule $s): bool => $s->status === 'scheduled' && $s->departure_time?->isToday()
        );

        $paidBookings = Booking::query()
            ->with('schedule:id,route_id')
            ->where('bus_operator_id', $operatorId)
            ->whereIn('status', [Booking::STATUS_PAID, Booking::STATUS_PRINTED])
            ->get(['id', 'schedule_id', 'pax_count']);

        $hubsPayload = $airports
            ->filter(fn (Airport $a): bool => $a->latitude !== null && $a->longitude !== null)
            ->map(fn (Airport $a): array => [
                'id' => $a->id,
                'code' => $a->code,
                'name' => $a->name,
                'city' => $a->city ?? '',
                'lat' => (float) $a->latitude,
                'lng' => (float) $a->longitude,
            ])
            ->values()
            ->all();

        $routesPayload = $routes->map(function (BusRoute $route) use ($todaySchedules, $paidBookings): array {
            $routeSchedules = $todaySchedules->where('route_id', $route->id);
            $routeBookings = $paidBookings->filter(fn (Booking $b): bool => $b->schedule?->route_id === $route->id);
            $startingPrice = $routeSchedules->min('price');

            return [
                'id' => $route->id,
                'airport_id' => $route->airport_id,
                'airport_code' => $route->airport?->code ?? '',
                'airport_name' => $route->airport?->name ?? '',
                'airport_lat' => $route->airport?->latitude !== null ? (float) $route->airport->latitude : null,
                'airport_lng' => $route->airport?->longitude !== null ? (float) $route->airport->longitude : null,
                'destination_name' => $route->destination_name,
                'destination_area' => $route->destination_area,
                'estimated_minutes' => $route->estimated_minutes,
                'lat' => $route->latitude !== null ? (float) $route->latitude : null,
                'lng' => $route->longitude !== null ? (float) $route->longitude : null,
                'is_popular' => $route->is_popular,
                'schedules_today' => $routeSchedules->count(),
                'starting_price' => $startingPrice !== null ? (int) $startingPrice : 0,
                'tickets_sold' => (int) $routeBookings->sum('pax_count'),
            ];
        })->values()->all();

        return [
            'widgetId' => 'mitra-route-map',
            'title' => 'Peta Rute Layanan Armada PO',
            'subtitle' => 'Jaringan rute bandara yang dilayani oleh armada Anda',
            'hubs' => $hubsPayload,
            'routes' => $routesPayload,
            'totalSchedulesToday' => $todaySchedules->count(),
        ];
    }
}
