<x-filament-widgets::widget>
    <div
        class="klz-map-card"
        x-data="kilatzRouteMap(@js($hubs), @js($routes))"
        wire:ignore
    >
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between mb-4">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">{{ $title }}</h3>
                    <span class="klz-brand-badge">{{ count($hubs) }} Hub</span>
                    <span class="klz-brand-badge">{{ count($routes) }} Rute</span>
                    <span class="klz-brand-badge">{{ $totalSchedulesToday }} Jadwal Hari Ini</span>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $subtitle }}</p>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <button
                    type="button"
                    class="klz-pill-btn"
                    :class="selectedAirport === 'all' ? 'is-active' : ''"
                    x-on:click="setAirport('all')"
                >
                    Semua Hub
                </button>
                @foreach ($hubs as $hub)
                    <button
                        type="button"
                        class="klz-pill-btn"
                        :class="selectedAirport === '{{ $hub['code'] }}' ? 'is-active' : ''"
                        x-on:click="setAirport('{{ $hub['code'] }}')"
                    >
                        {{ $hub['code'] }}
                    </button>
                @endforeach
            </div>
        </div>

        <div id="{{ $widgetId }}" x-ref="mapContainer" class="klz-map-canvas"></div>

        @if (count($routes) > 0)
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-4">
                @foreach ($routes as $route)
                    <div
                        class="klz-route-mini-card"
                        x-show="selectedAirport === 'all' || selectedAirport === '{{ $route['airport_code'] }}'"
                        x-on:click="focusRoute({{ $route['id'] }})"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-primary-600 dark:text-primary-400">
                                {{ $route['airport_code'] }} &rarr; {{ $route['destination_area'] }}
                            </span>
                            <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                                {{ $route['estimated_minutes'] }} mnt
                            </span>
                        </div>
                        <div class="text-sm font-bold text-gray-900 dark:text-white mt-1">
                            {{ $route['destination_name'] }}
                        </div>
                        <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400 mt-2">
                            <span>
                                @if ($route['starting_price'] > 0)
                                    Mulai <strong class="text-gray-800 dark:text-gray-200">Rp {{ number_format($route['starting_price'], 0, ',', '.') }}</strong>
                                @else
                                    Belum ada jadwal
                                @endif
                            </span>
                            <span>{{ $route['schedules_today'] }} jadwal &bull; {{ $route['tickets_sold'] }} pax</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
