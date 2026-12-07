<x-filament-widgets::widget>
    <div
        class="klz-map-card"
        x-data="{
            hubs: @js($hubs),
            routes: @js($routes),
            selectedAirport: 'all',
            map: null,
            tileLayer: null,
            layerGroup: null,
            init() {
                const boot = () => {
                    if (typeof window.L === 'undefined') {
                        setTimeout(boot, 120);
                        return;
                    }
                    this.renderMap();
                };
                boot();
            },
            renderMap() {
                const el = this.$refs.mapContainer;
                if (!el || this.map) return;

                this.map = window.L.map(el, {
                    scrollWheelZoom: false,
                    zoomControl: true,
                }).setView([-6.6, 108.5], 6);

                this.tileLayer = window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                    maxZoom: 19,
                }).addTo(this.map);

                this.layerGroup = window.L.layerGroup().addTo(this.map);
                this.drawNetwork();
            },
            setAirport(code) {
                this.selectedAirport = code;
                this.drawNetwork();
            },
            focusRoute(routeId) {
                if (!this.map) return;
                const r = this.routes.find((item) => item.id === routeId);
                if (r && r.lat !== null && r.lng !== null && r.airport_lat !== null && r.airport_lng !== null) {
                    const bounds = window.L.latLngBounds([
                        [r.airport_lat, r.airport_lng],
                        [r.lat, r.lng],
                    ]);
                    this.map.fitBounds(bounds, { padding: [45, 45], maxZoom: 11 });
                }
            },
            drawNetwork() {
                if (!this.map || !this.layerGroup) return;
                this.layerGroup.clearLayers();
                const points = [];

                const visibleHubs = this.selectedAirport === 'all'
                    ? this.hubs
                    : this.hubs.filter((h) => h.code === this.selectedAirport);

                visibleHubs.forEach((hub) => {
                    points.push([hub.lat, hub.lng]);
                    const marker = window.L.circleMarker([hub.lat, hub.lng], {
                        radius: 9,
                        color: '#ffffff',
                        weight: 2.5,
                        fillColor: '#1D4ED8',
                        fillOpacity: 1,
                    }).addTo(this.layerGroup);

                    marker.bindPopup(
                        `<div style='min-width:170px'>
                            <div style='font-weight:800;font-size:13px;color:#1D4ED8'>HUB ${hub.code}</div>
                            <div style='font-weight:600;margin-top:2px'>${hub.name}</div>
                            <div style='font-size:12px;opacity:0.75'>${hub.city}</div>
                        </div>`
                    );
                });

                const visibleRoutes = this.selectedAirport === 'all'
                    ? this.routes
                    : this.routes.filter((r) => r.airport_code === this.selectedAirport);

                visibleRoutes.forEach((r) => {
                    if (r.lat === null || r.lng === null) return;
                    points.push([r.lat, r.lng]);

                    if (r.airport_lat !== null && r.airport_lng !== null) {
                        window.L.polyline([[r.airport_lat, r.airport_lng], [r.lat, r.lng]], {
                            color: r.is_popular ? '#1D4ED8' : '#0EA5E9',
                            weight: 3,
                            opacity: 0.8,
                            dashArray: '7, 6',
                        }).addTo(this.layerGroup);
                    }

                    const destMarker = window.L.circleMarker([r.lat, r.lng], {
                        radius: 7,
                        color: '#ffffff',
                        weight: 2,
                        fillColor: r.is_popular ? '#10B981' : '#0EA5E9',
                        fillOpacity: 1,
                    }).addTo(this.layerGroup);

                    const priceText = r.starting_price > 0
                        ? 'Rp ' + Number(r.starting_price).toLocaleString('id-ID')
                        : 'Belum ada jadwal';

                    destMarker.bindPopup(
                        `<div style='min-width:190px'>
                            <div style='font-size:11px;font-weight:700;opacity:0.7'>${r.airport_code} &rarr; ${r.destination_area}</div>
                            <div style='font-weight:800;font-size:13px;margin:2px 0'>${r.destination_name}</div>
                            <div style='font-size:12px'>Estimasi: <b>${r.estimated_minutes} mnt</b></div>
                            <div style='font-size:12px'>Mulai: <b>${priceText}</b></div>
                            <div style='font-size:12px'>Jadwal hari ini: <b>${r.schedules_today}</b> &bull; Terjual: <b>${r.tickets_sold} pax</b></div>
                        </div>`
                    );
                });

                if (points.length > 0) {
                    const bounds = window.L.latLngBounds(points);
                    this.map.fitBounds(bounds, { padding: [40, 40], maxZoom: 11 });
                }
            }
        }"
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
