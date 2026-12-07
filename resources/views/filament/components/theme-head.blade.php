<meta name="theme-color" content="#1D4ED8" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#0B1120" media="(prefers-color-scheme: dark)">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer crossorigin=""></script>
<link rel="stylesheet" href="{{ asset('css/kilatz-theme.css') }}?v={{ file_exists(public_path('css/kilatz-theme.css')) ? filemtime(public_path('css/kilatz-theme.css')) : time() }}">
<script>
    window.kilatzRouteMap = function (hubs, routes) {
        return {
            hubs: hubs || [],
            routes: routes || [],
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
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors',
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
                        `<div style="min-width:170px">
                            <div style="font-weight:800;font-size:13px;color:#1D4ED8">HUB ${hub.code}</div>
                            <div style="font-weight:600;margin-top:2px">${hub.name}</div>
                            <div style="font-size:12px;opacity:0.75">${hub.city}</div>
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
                        `<div style="min-width:190px">
                            <div style="font-size:11px;font-weight:700;opacity:0.7">${r.airport_code} &rarr; ${r.destination_area}</div>
                            <div style="font-weight:800;font-size:13px;margin:2px 0">${r.destination_name}</div>
                            <div style="font-size:12px">Estimasi: <b>${r.estimated_minutes} mnt</b></div>
                            <div style="font-size:12px">Mulai: <b>${priceText}</b></div>
                            <div style="font-size:12px">Jadwal hari ini: <b>${r.schedules_today}</b> &bull; Terjual: <b>${r.tickets_sold} pax</b></div>
                        </div>`
                    );
                });

                if (points.length > 0) {
                    const bounds = window.L.latLngBounds(points);
                    this.map.fitBounds(bounds, { padding: [40, 40], maxZoom: 11 });
                }
            },
        };
    };
</script>
