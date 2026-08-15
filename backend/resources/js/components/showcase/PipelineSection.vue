<script setup lang="ts">
const STEPS = [
    {
        n: '01',
        title: 'Simulator writes',
        body: 'An artisan loop moves the fleet and writes every position with telemetry fields through the client.',
        tag: 'SET · FIELDS',
    },
    {
        n: '02',
        title: 'Tile38 evaluates',
        body: 'Every fence is a WITHIN search running FENCE + DETECT inside Tile38. Crossings are detected at write time.',
        tag: 'WITHIN · FENCE',
    },
    {
        n: '03',
        title: 'Webhook fires',
        body: 'Tile38 POSTs the enter/exit/cross JSON to a Laravel route. No polling, no extra store.',
        tag: 'SETHOOK → POST',
    },
    {
        n: '04',
        title: 'Browser updates',
        body: 'Laravel broadcasts the event; Reverb pushes it to the console over WebSocket; the scope pings.',
        tag: 'REVERB → WS',
    },
];
</script>

<template>
    <section class="border-b border-border/70 bg-card">
        <div class="mx-auto max-w-6xl px-6 py-16">
            <div class="mb-10 max-w-2xl">
                <div class="mb-3 font-mono text-[10px] tracking-[0.28em] text-teal-300/80">
                    UNDER THE HOOD
                </div>
                <h2 class="font-display text-3xl font-semibold tracking-tight text-slate-100 sm:text-4xl">
                    One fluent client, the whole pipeline
                </h2>
                <p class="mt-3 font-sans text-sm leading-relaxed text-slate-400">
                    Nothing on this page is faked. The map is a real Tile38 1.38 instance, written to by a
                    simulator through the client, and every event you see crossed a real geofence first.
                </p>
            </div>

            <div class="grid gap-px overflow-hidden rounded-lg border border-border/60 bg-border/40 sm:grid-cols-2 lg:grid-cols-4">
                <div v-for="step in STEPS" :key="step.n" class="bg-card p-5">
                    <div class="flex items-baseline justify-between">
                        <span class="font-mono text-sm text-teal-300/80">{{ step.n }}</span>
                        <span class="font-mono text-[9px] tracking-wider text-slate-600">{{ step.tag }}</span>
                    </div>
                    <h3 class="mt-3 font-display text-base font-medium text-slate-200">
                        {{ step.title }}
                    </h3>
                    <p class="mt-2 font-sans text-[12px] leading-relaxed text-slate-400">
                        {{ step.body }}
                    </p>
                </div>
            </div>

            <div class="mt-8 flex flex-wrap items-center gap-2 font-mono text-[10px] text-slate-500">
                <span class="rounded border border-border/70 bg-background px-2 py-1 tracking-wider">tile38/tile38:1.38.0</span>
                <span class="rounded border border-border/70 bg-background px-2 py-1 tracking-wider">laravel/reverb</span>
                <span class="rounded border border-border/70 bg-background px-2 py-1 tracking-wider">laravel/framework ^13</span>
                <span class="rounded border border-border/70 bg-background px-2 py-1 tracking-wider">vue 3 + maplibre-gl</span>
                <span class="rounded border border-border/70 bg-background px-2 py-1 tracking-wider">php-geojson</span>
            </div>
        </div>
    </section>
</template>
