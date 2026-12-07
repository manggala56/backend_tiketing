<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Airport;
use App\Models\Booking;
use App\Models\BusRoute;
use App\Models\Schedule;
use App\Models\User;
use Filament\Widgets\Widget;

class RouteNetworkMapWidget extends Widget
{
    protected static string $view = 'filament.widgets.route-network-map';

    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $user = auth()->user();
        $scopedAirportId = ($user instanceof User && $user->isLocalAdmin()) ? $user->airport_id : null;

        $airports = Airport::query()
            ->where('is_active', true)
            ->when($scopedAirportId !== null, fn ($q) => $q->where('id', $scopedAirportId))
            ->orderBy('code')
            ->get();

        $routes = BusRoute::query()
            ->with('airport')
            ->where('is_active', true)
            ->when($scopedAirportId !== null, fn ($q) => $q->where('airport_id', $scopedAirportId))
            ->orderBy('airport_id')
            ->orderByDesc('is_popular')
            ->orderBy('destination_name')
            ->get();

        $todaySchedules = Schedule::query()
            ->where('status', 'scheduled')
            ->whereDate('departure_time', today())
            ->when($scopedAirportId !== null, fn ($q) => $q->where('airport_id', $scopedAirportId))
            ->get(['route_id', 'price', 'available_quota']);

        $paidBookings = Booking::query()
            ->with('schedule:id,route_id')
            ->whereIn('status', [Booking::STATUS_PAID, Booking::STATUS_PRINTED])
            ->when($scopedAirportId !== null, fn ($q) => $q->where('airport_id', $scopedAirportId))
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
            'widgetId' => 'admin-route-map',
            'title' => 'Peta Jaringan Rute Bus Bandara',
            'subtitle' => $scopedAirportId ? 'Cakupan rute aktif bandara cabang' : 'Overview seluruh hub bandara & destinasi nasional',
            'hubs' => $hubsPayload,
            'routes' => $routesPayload,
            'totalSchedulesToday' => $todaySchedules->count(),
        ];
    }
}
