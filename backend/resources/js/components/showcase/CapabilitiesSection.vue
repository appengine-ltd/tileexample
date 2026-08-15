<script setup lang="ts">
import { computed, inject, ref } from 'vue';
import { consoleKey } from '@/composables/consoleKey';
import { highlightPhp } from '@/lib/php';

const state = inject(consoleKey)!;

const active = ref('nearby');

const SCENARIOS = [
    {
        id: 'nearby',
        tab: 'Store locator',
        title: 'Store locator',
        body: 'Ask Tile38 "what is near me, ordered by distance?" and it answers in a single round trip. Perfect for "5 couriers within 1.5 km".',
        proves: ['Objects ordered by distance from a point', 'limit + distance + points output', 'Sub-millisecond on real data'],
        runnable: true,
        run: () => state.runQuery('nearby'),
        code: `$result = $tile38->nearby('fleet', Point::make(39.7392, -104.9903, 1500))
    ->limit(100)
    ->distance()
    ->points()
    ->execute();`,
    },
    {
        id: 'within',
        tab: 'Delivery radius',
        title: 'Delivery radius',
        body: 'Full containment, not proximity. WITHIN returns only objects inside the boundary — the difference between "overlapping" and "inside".',
        proves: ['Strict spatial containment', 'BOUNDS or polygon areas', 'BUFFER support for fuzzy edges'],
        runnable: true,
        run: () => state.runQuery('within'),
        code: `$result = $tile38->within('fleet', Bounds::make(
    39.7260, -104.9825, 39.7315, -104.9725,
))
    ->limit(100)
    ->points()
    ->execute();`,
    },
    {
        id: 'intersects',
        tab: 'No-fly detection',
        title: 'No-fly detection',
        body: 'INTERSECTS answers "which objects touch this area?" — the engine behind no-fly zones, right-of-way checks and boundary audits.',
        proves: ['Geometry intersection, not just points', 'CIRCLE / SECTOR / polygon areas', 'The same primitive powers webhook fences'],
        runnable: true,
        run: () => state.runQuery('intersects'),
        code: `$result = $tile38->intersects('fleet', Circle::make(39.7392, -104.9903, 800))
    ->limit(100)
    ->points()
    ->execute();`,
    },
    {
        id: 'scan',
        tab: 'Fleet inventory',
        title: 'Fleet inventory',
        body: 'SCAN streams the whole key — with MATCH and WHERE filters for type, status or field ranges. The data this page renders came from a SCAN.',
        proves: ['Cursor-based iteration of a key', 'MATCH globbing over ids', 'WHERE filters over fields'],
        runnable: true,
        run: () => state.runQuery('scan'),
        code: `$result = $tile38->scan('fleet')
    ->match('drone*')
    ->objects()
    ->execute();`,
    },
    {
        id: 'webhook',
        tab: 'Geofence alerts',
        title: 'Geofence alerts',
        body: 'The hero of this page: a WITHIN search flagged with FENCE + DETECT. Tile38 POSTs to your endpoint the moment a boundary is crossed — no client polling.',
        proves: ['enter / exit / cross detection', 'Server-push webhooks to any endpoint', 'SETHOOK + HOOKS management'],
        runnable: false,
        run: () => {},
        code: `$tile38->sethook(
    'fence-delivery',
    'https://app.example.com/hooks/tile38',
    'WITHIN', 'fleet', GeoJson::make($deliveryZone),
)
    ->fence()
    ->detect('enter,exit,cross')
    ->execute();`,
    },
    {
        id: 'scripting',
        tab: 'Lua scripting',
        title: 'Lua scripting',
        body: 'Server-side Lua runs next to the data — no network hops for multi-step logic like weighted scoring or throttled alerts.',
        proves: ['EVAL / EVALSHA round trips', 'Atomic server-side logic', 'Script cache management'],
        runnable: false,
        run: () => {},
        code: `$result = $tile38->eval(
    'return redis.call("NEARBY", KEYS[1], ARGV[1], ARGV[2], "LIMIT", 5)',
    ['fleet', 'POINT', 39.7392, -104.9903, 5000],
    1, 1,
)->execute();`,
    },
    {
        id: 'replication',
        tab: 'Replication',
        title: 'Replication',
        body: 'FOLLOW a leader for read scaling across nodes — the client manages the whole lifecycle with one fluent call.',
        proves: ['FOLLOW / AOF / AOFMD5 commands', 'Leader-follower topology', 'AOFMD5 integrity checks'],
        runnable: false,
        run: () => {},
        code: `$tile38->follow('tile38-leader', 9851)->execute();

$tile38->aofmd5('fleet')->execute(); // integrity digest`,
    },
];

const current = computed(() => SCENARIOS.find((scenario) => scenario.id === active.value) ?? SCENARIOS[0]);
const highlighted = computed(() => highlightPhp(current.value.code));
</script>

<template>
    <section class="border-b border-border/70 bg-background">
        <div class="mx-auto max-w-6xl px-6 py-16">
            <div class="mb-10 max-w-2xl">
                <div class="mb-3 font-mono text-[10px] tracking-[0.28em] text-amber-300/80">
                    MULTI-SCENARIO PLAYGROUND
                </div>
                <h2 class="font-display text-3xl font-semibold tracking-tight text-slate-100 sm:text-4xl">
                    One client, every location pattern
                </h2>
                <p class="mt-3 font-sans text-sm leading-relaxed text-slate-400">
                    These are the patterns the docs call tutorials: store locator, delivery radius,
                    no-fly zones, geofence alerts. Each maps to a handful of fluent calls.
                </p>
            </div>

            <div class="flex flex-wrap gap-1.5">
                <button
                    v-for="scenario in SCENARIOS"
                    :key="scenario.id"
                    class="rounded-full border px-3.5 py-1.5 font-mono text-[10px] tracking-wider transition-colors"
                    :class="
                        active === scenario.id
                            ? 'border-teal-400/60 bg-teal-400/10 text-teal-200'
                            : 'border-border/70 bg-card text-slate-400 hover:border-teal-400/30 hover:text-slate-200'
                    "
                    @click="active = scenario.id"
                >
                    {{ scenario.tab }}
                </button>
            </div>

            <div class="mt-6 grid min-w-0 gap-6 lg:grid-cols-2">
                <div class="min-w-0">
                    <h3 class="font-display text-xl font-semibold tracking-tight text-slate-100">
                        {{ current.title }}
                    </h3>
                    <p class="mt-3 font-sans text-sm leading-relaxed text-slate-400">
                        {{ current.body }}
                    </p>
                    <ul class="mt-5 space-y-2">
                        <li
                            v-for="prove in current.proves"
                            :key="prove"
                            class="flex items-start gap-2.5 font-sans text-[12px] text-slate-300"
                        >
                            <svg width="13" height="13" viewBox="0 0 13 13" class="mt-0.5 shrink-0 text-teal-300" aria-hidden="true">
                                <circle cx="6.5" cy="6.5" r="5.5" fill="none" stroke="currentColor" stroke-width="1.4" />
                                <circle cx="6.5" cy="6.5" r="1.6" fill="currentColor" />
                            </svg>
                            {{ prove }}
                        </li>
                    </ul>
                    <button
                        v-if="current.runnable"
                        class="mt-6 inline-flex items-center gap-2 rounded-md border border-teal-400/50 bg-teal-400/10 px-4 py-2 font-mono text-[11px] tracking-wider text-teal-200 transition-colors hover:bg-teal-400/20"
                        @click="current.run()"
                    >
                        <span>RUN ON MAP</span>
                        <span class="text-teal-300/60">↗</span>
                    </button>
                    <div v-else class="mt-6 font-mono text-[10px] tracking-wider text-slate-600">
                        LIVE PROOF ABOVE — the hero runs this pattern against Tile38
                    </div>
                </div>

                <div class="min-w-0 overflow-hidden rounded-lg border border-border/70 bg-[#0a1211]">
                    <div class="flex items-center justify-between border-b border-border/50 px-4 py-2.5">
                        <span class="font-mono text-[9px] tracking-wider text-slate-500">
                            {{ current.id }}.php
                        </span>
                        <span class="font-mono text-[9px] tracking-wider text-teal-300/70">tile38-php-client</span>
                    </div>
                    <pre class="overflow-x-auto p-4 font-mono text-[11.5px] leading-relaxed whitespace-pre text-slate-300"><code v-html="highlighted" /></pre>
                </div>
            </div>
        </div>
    </section>
</template>
