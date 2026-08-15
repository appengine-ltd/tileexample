<script setup lang="ts">
import maplibregl from 'maplibre-gl';
import 'maplibre-gl/dist/maplibre-gl.css';
import { inject, onBeforeUnmount, onMounted, ref } from 'vue';
import { consoleKey } from '@/composables/consoleKey';
import type { Device, DeviceType, Fence } from '@/types';
import { DEVICE_COLORS } from '@/types';

const state = inject(consoleKey)!;

const mapEl = ref<HTMLElement | null>(null);
const overlayEl = ref<SVGSVGElement | null>(null);

const ringRadiiMeters = [1000, 2000, 3000];
const centerPixel = ref({ x: 0, y: 0 });
const rings = ref<{ radius: number; px: number }[]>([]);
const cursorLngLat = ref<{ lng: number; lat: number } | null>(null);
const zoom = ref(0);
const bearing = ref(0);

let map: maplibregl.Map | null = null;
let rafId = 0;
let overlayRafId = 0;
let deviceSource: maplibregl.GeoJSONSource | null = null;
let fenceSource: maplibregl.GeoJSONSource | null = null;
let querySource: maplibregl.GeoJSONSource | null = null;
let resizeObserver: ResizeObserver | null = null;

interface FenceFeature {
    type: 'Feature';
    properties: { name: string; color: string; label: string; pulse: number };
    geometry: { type: 'Polygon'; coordinates: [number, number][][] };
}

interface PointFeature {
    type: 'Feature';
    properties: Record<string, unknown>;
    geometry: { type: 'Point'; coordinates: [number, number] };
}

function fenceFeatures(): FenceFeature[] {
    const pulseAt = state.flash.value?.at ?? 0;
    const pulsingFence = state.flash.value?.fence ?? '';
    const elapsed = pulseAt ? Math.min(1, (Date.now() - pulseAt) / 900) : 1;
    const pulse = pulsingFence ? Math.max(0, 1 - elapsed) : 0;

    return state.fences.value.map((fence: Fence) => ({
        type: 'Feature' as const,
        properties: {
            name: fence.name,
            label: fence.label,
            color: fence.color,
            pulse: fence.name === pulsingFence ? pulse : 0,
        },
        geometry: {
            type: 'Polygon' as const,
            coordinates: fence.geojson.geometry.coordinates,
        },
    }));
}

function deviceFeatures(): PointFeature[] {
    return state.devices.value.map((device: Device) => {
        const color = DEVICE_COLORS[device.type as DeviceType] ?? '#2dd4bf';
        const matched = isMatched(device.id);

        return {
            type: 'Feature' as const,
            properties: {
                id: device.id,
                type: device.type,
                color,
                matched: matched ? 1 : 0,
                speed: device.fields.speed_kmh ?? 0,
                battery: device.fields.battery ?? 0,
                heading: device.fields.heading ?? 0,
            },
            geometry: {
                type: 'Point' as const,
                coordinates: device.coordinates,
            },
        };
    });
}

function isMatched(id: string): boolean {
    const outcome = state.query.value;

    if (!outcome || outcome.error) {
        return false;
    }

    return outcome.results.some((result) => result.id === id);
}

function queryFeatures(): PointFeature[] {
    const outcome = state.query.value;

    if (!outcome || outcome.error) {
        return [];
    }

    const rings = outcome.results.map((result) => ({
        type: 'Feature' as const,
        properties: { id: result.id, distance: result.distance ?? 0 },
        geometry: { type: 'Point' as const, coordinates: result.coordinates },
    }));

    if (outcome.radius) {
        rings.push({
            type: 'Feature' as const,
            properties: { id: '__area', distance: 0 },
            geometry: {
                type: 'Point' as const,
                coordinates: outcome.center,
            },
        });
    }

    return rings;
}

function updateSources(): void {
    if (deviceSource) {
        deviceSource.setData({ type: 'FeatureCollection', features: deviceFeatures() });
    }

    if (fenceSource) {
        fenceSource.setData({ type: 'FeatureCollection', features: fenceFeatures() });
    }

    if (querySource) {
        querySource.setData({ type: 'FeatureCollection', features: queryFeatures() });
    }
}

function projectOverlay(): void {
    if (!map || !overlayEl.value) {
        return;
    }

    const center = map.getCenter();
    const size = map.getCanvas().clientWidth || map.getCanvas().width;

    const projected = map.project([center.lng, center.lat]);
    centerPixel.value = { x: projected.x, y: projected.y };

    const point = map.project([center.lng, center.lat]);
    const radii: { radius: number; px: number }[] = [];

    for (const meters of ringRadiiMeters) {
        const east = map.project([center.lng + (meters / 111_320) / Math.cos((center.lat * Math.PI) / 180), center.lat]);
        const px = Math.hypot(east.x - point.x, east.y - point.y);
        radii.push({ radius: meters, px: Math.round(px) });
    }

    rings.value = radii;
    zoom.value = map.getZoom();
    bearing.value = map.getBearing();
    overlayEl.value.setAttribute('viewBox', `0 0 ${size} ${size}`);
}

function tick(): void {
    updateSources();
    rafId = requestAnimationFrame(tick);
}

function overlayTick(): void {
    projectOverlay();
    overlayRafId = requestAnimationFrame(overlayTick);
}

onMounted(() => {
    if (!mapEl.value) {
        return;
    }

    const { lng, lat } = state.center.value;

    map = new maplibregl.Map({
        container: mapEl.value,
        center: [lng, lat],
        zoom: 13.1,
        bearing: 0,
        pitch: 0,
        attributionControl: false,
        style: {
            version: 8,
            sources: {
                base: {
                    type: 'raster',
                    tiles: ['https://basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png'],
                    tileSize: 256,
                    attribution: '© OpenStreetMap · © CARTO',
                },
            },
            layers: [
                {
                    id: 'base',
                    type: 'raster',
                    source: 'base',
                    paint: {
                        'raster-saturation': -0.35,
                        'raster-brightness-max': 0.5,
                        'raster-contrast': 0.12,
                    },
                },
            ],
        },
    });

    map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'bottom-right');
    map.dragRotate.disable();
    map.touchZoomRotate.disableRotation();

    // The scope mounts before flex layout settles, so MapLibre may read a
    // zero-height container. Observe the element and re-measure on every change.
    resizeObserver = new ResizeObserver(() => {
        map?.resize();
    });
    resizeObserver.observe(mapEl.value);
    requestAnimationFrame(() => map?.resize());

    map.on('load', () => {
        map!.addSource('fences', {
            type: 'geojson',
            data: { type: 'FeatureCollection', features: [] },
        });
        map!.addSource('devices', {
            type: 'geojson',
            data: { type: 'FeatureCollection', features: [] },
        });
        map!.addSource('query', {
            type: 'geojson',
            data: { type: 'FeatureCollection', features: [] },
        });

        map!.addLayer({
            id: 'fence-fill',
            type: 'fill',
            source: 'fences',
            paint: {
                'fill-color': ['get', 'color'],
                'fill-opacity': ['interpolate', ['linear'], ['get', 'pulse'], 0, 0.07, 1, 0.28],
            },
        });
        map!.addLayer({
            id: 'fence-line',
            type: 'line',
            source: 'fences',
            paint: {
                'line-color': ['get', 'color'],
                'line-width': ['interpolate', ['linear'], ['get', 'pulse'], 0, 1.5, 1, 5],
                'line-opacity': ['interpolate', ['linear'], ['get', 'pulse'], 0, 0.55, 1, 1],
                'line-dasharray': [2, 2],
            },
        });

        map!.addLayer({
            id: 'device-glow',
            type: 'circle',
            source: 'devices',
            paint: {
                'circle-radius': 10,
                'circle-color': ['get', 'color'],
                'circle-opacity': 0.22,
                'circle-blur': 1,
            },
        });
        map!.addLayer({
            id: 'device-core',
            type: 'circle',
            source: 'devices',
            paint: {
                'circle-radius': 4,
                'circle-color': ['get', 'color'],
                'circle-stroke-width': 1,
                'circle-stroke-color': '#0a1211',
            },
        });
        map!.addLayer({
            id: 'device-match',
            type: 'circle',
            source: 'devices',
            filter: ['==', ['get', 'matched'], 1],
            paint: {
                'circle-radius': ['interpolate', ['linear'], ['get', 'battery'], 0, 8, 100, 8],
                'circle-color': 'transparent',
                'circle-stroke-width': 2,
                'circle-stroke-color': '#fbbf24',
                'circle-opacity': 0.9,
            },
        });

        map!.addLayer({
            id: 'query-area',
            type: 'circle',
            source: 'query',
            filter: ['==', ['get', 'id'], '__area'],
            paint: {
                'circle-radius': ['interpolate', ['linear'], ['zoom'], 0, 1, 22, 240],
                'circle-color': 'transparent',
                'circle-stroke-width': 1.5,
                'circle-stroke-color': '#fbbf24',
                'circle-opacity': 0.9,
            },
        });
        map!.addLayer({
            id: 'query-matches',
            type: 'circle',
            source: 'query',
            filter: ['!=', ['get', 'id'], '__area'],
            paint: {
                'circle-radius': 7,
                'circle-color': 'transparent',
                'circle-stroke-width': 2,
                'circle-stroke-color': '#fbbf24',
                'circle-opacity': 0.95,
            },
        });

        fenceSource = map!.getSource('fences') as maplibregl.GeoJSONSource;
        deviceSource = map!.getSource('devices') as maplibregl.GeoJSONSource;
        querySource = map!.getSource('query') as maplibregl.GeoJSONSource;

        updateSources();
        projectOverlay();
    });

    map.on('mousemove', (event) => {
        cursorLngLat.value = { lng: event.lngLat.lng, lat: event.lngLat.lat };
    });
    map.on('mouseleave', () => {
        cursorLngLat.value = null;
    });
    map.on('move', () => projectOverlay());

    rafId = requestAnimationFrame(tick);
    overlayRafId = requestAnimationFrame(overlayTick);
});

onBeforeUnmount(() => {
    cancelAnimationFrame(rafId);
    cancelAnimationFrame(overlayRafId);
    resizeObserver?.disconnect();
    map?.remove();
    map = null;
});

const formatCoord = (value: number) => value.toFixed(5);
</script>

<template>
    <div class="relative h-full w-full overflow-hidden bg-background">
        <div ref="mapEl" class="h-full w-full" />

        <!-- Radar scope overlay -->
        <svg
            ref="overlayEl"
            class="pointer-events-none absolute inset-0 h-full w-full"
            :viewBox="`0 0 ${zoom ? 100 : 100} 100`"
            preserveAspectRatio="none"
        >
            <g :transform="`translate(${centerPixel.x} ${centerPixel.y})`">
                <circle
                    v-for="ring in rings"
                    :key="ring.radius"
                    :r="ring.px"
                    fill="none"
                    stroke="rgba(45, 212, 191, 0.16)"
                    stroke-width="1"
                />
                <line
                    v-for="angle in [0, 30, 60, 90, 120, 150]"
                    :key="angle"
                    x1="0"
                    y1="0"
                    :x2="Math.cos((angle * Math.PI) / 180) * (rings[rings.length - 1]?.px ?? 0)"
                    :y2="Math.sin((angle * Math.PI) / 180) * (rings[rings.length - 1]?.px ?? 0)"
                    stroke="rgba(45, 212, 191, 0.08)"
                    stroke-width="1"
                />
            </g>
            <g :transform="`translate(${centerPixel.x} ${centerPixel.y})`">
                <text
                    v-for="ring in rings"
                    :key="'label-' + ring.radius"
                    :x="ring.px + 4"
                    :y="-4"
                    class="fill-teal-200/70 font-mono"
                    font-size="9"
                >
                    {{ ring.radius >= 1000 ? `${ring.radius / 1000} km` : `${ring.radius} m` }}
                </text>
            </g>
            <g :transform="`translate(${centerPixel.x} ${centerPixel.y})`">
                <line x1="0" y1="-6" x2="0" y2="6" stroke="rgba(45,212,191,0.5)" stroke-width="1" />
                <line x1="-6" y1="0" x2="6" y2="0" stroke="rgba(45,212,191,0.5)" stroke-width="1" />
            </g>
        </svg>

        <!-- Rotating sweep, clipped to the outer ring -->
        <div
            class="pointer-events-none absolute overflow-hidden"
            :style="{
                left: centerPixel.x + 'px',
                top: centerPixel.y + 'px',
                width: (rings[rings.length - 1]?.px ?? 0) * 2 + 'px',
                height: (rings[rings.length - 1]?.px ?? 0) * 2 + 'px',
                marginLeft: -(rings[rings.length - 1]?.px ?? 0) + 'px',
                marginTop: -(rings[rings.length - 1]?.px ?? 0) + 'px',
                borderRadius: '50%',
            }"
        >
            <div class="radar-sweep absolute inset-0" />
        </div>

        <!-- Compass -->
        <div class="absolute top-4 right-4 flex flex-col items-center font-mono text-[10px] text-teal-200/60">
            <span class="mb-1">N</span>
            <div class="relative h-8 w-8 rounded-full border border-teal-300/20">
                <div
                    class="absolute top-1/2 left-1/2 h-3 w-px origin-bottom -translate-x-1/2 -translate-y-full bg-teal-300/70"
                    :style="{ transform: `translate(-50%, -100%) rotate(${bearing}deg)` }"
                />
            </div>
        </div>

        <!-- HUD: top-left -->
        <div class="absolute top-4 left-4 flex flex-col gap-1 font-mono text-[10px] tracking-wider">
            <div class="flex items-center gap-2">
                <span
                    class="h-2 w-2 rounded-full"
                    :class="state.ok.value ? 'bg-teal-400' : 'bg-rose-500'"
                    :style="{ boxShadow: state.ok.value ? '0 0 8px rgba(45,212,191,0.9)' : 'none' }"
                />
                <span class="text-teal-200/90">{{ state.ok.value ? 'LIVE' : 'OFFLINE' }}</span>
            </div>
            <div class="text-slate-400">
                TILE38 <span class="text-teal-200/80">{{ state.tile38Version.value || '—' }}</span>
            </div>
            <div class="text-slate-400">
                <span class="text-teal-200/80">{{ state.count.value }}</span> OBJECTS
            </div>
        </div>

        <!-- HUD: bottom-left cursor -->
        <div class="absolute bottom-4 left-4 font-mono text-[10px] text-slate-500">
            <template v-if="cursorLngLat">
                {{ formatCoord(cursorLngLat.lng) }}°E · {{ formatCoord(cursorLngLat.lat) }}°N
            </template>
            <template v-else>lng — · lat —</template>
        </div>

        <!-- HUD: bottom-right zoom -->
        <div class="absolute right-4 bottom-4 font-mono text-[10px] text-slate-500">
            z{{ zoom.toFixed(2) }}
        </div>

        <!-- Synthetic data notice -->
        <div
            class="absolute bottom-4 left-1/2 -translate-x-1/2 rounded-full border border-amber-400/25 bg-background/80 px-3 py-1 font-mono text-[9px] tracking-widest text-amber-200/70 backdrop-blur"
        >
            SYNTHETIC DEMO TELEMETRY · NOT REAL TRACKING
        </div>
    </div>
</template>
