<script setup lang="ts">
import { inject, ref } from 'vue';
import { consoleKey } from '@/composables/consoleKey';

const state = inject(consoleKey)!;

const running = ref<string | null>(null);

const QUERIES = [
    { id: 'nearby', label: 'NEARBY', detail: '1.5 km' },
    { id: 'within', label: 'WITHIN', detail: 'area' },
    { id: 'intersects', label: 'INTERSECTS', detail: '800 m' },
    { id: 'scan', label: 'SCAN', detail: 'all' },
];

async function run(id: string): Promise<void> {
    running.value = id;
    await state.runQuery(id);
    running.value = null;
}
</script>

<template>
    <section class="border-b border-border/70">
        <header class="flex items-center justify-between px-4 pt-3 pb-2">
            <h3 class="font-display text-[10px] font-medium tracking-[0.22em] text-slate-400 uppercase">
                Query console
            </h3>
            <span class="font-mono text-[9px] tracking-wider text-slate-600">REAL REQUESTS</span>
        </header>

        <div class="grid grid-cols-4 gap-1.5 px-3 pb-3">
            <button
                v-for="query in QUERIES"
                :key="query.id"
                class="group flex flex-col items-start gap-0.5 rounded-md border border-border/70 bg-card px-2 py-1.5 text-left transition-colors hover:border-teal-400/50 hover:bg-teal-400/5 disabled:opacity-50"
                :disabled="running !== null"
                @click="run(query.id)"
            >
                <span class="font-mono text-[9px] tracking-wider text-teal-300 group-hover:text-teal-200">
                    {{ running === query.id ? '…' : query.label }}
                </span>
                <span class="font-mono text-[9px] text-slate-600">{{ query.detail }}</span>
            </button>
        </div>

        <div
            v-if="state.query.value"
            class="border-t border-border/60 px-4 py-2"
        >
            <div class="flex items-center justify-between font-mono text-[9px] tracking-wider">
                <span class="text-teal-300">{{ state.query.value.command }}</span>
                <span class="text-slate-500">
                    {{ state.query.value.results.length }} OBJECTS
                    <template v-if="state.query.value.error"> · <span class="text-rose-400">ERR</span></template>
                </span>
            </div>

            <div v-if="state.query.value.error" class="mt-1.5 font-mono text-[10px] text-rose-400">
                {{ state.query.value.error }}
            </div>

            <div v-else-if="state.query.value.results.length" class="mt-1.5 max-h-28 space-y-1 overflow-y-auto">
                <div
                    v-for="result in state.query.value.results.slice(0, 12)"
                    :key="result.id"
                    class="flex items-center justify-between font-mono text-[10px]"
                >
                    <span class="text-slate-300">{{ result.id }}</span>
                    <span class="text-slate-500">
                        <template v-if="result.distance != null">{{ Math.round(result.distance) }} m</template>
                    </span>
                </div>
                <div
                    v-if="state.query.value.results.length > 12"
                    class="pt-0.5 font-mono text-[9px] text-slate-600"
                >
                    + {{ state.query.value.results.length - 12 }} more
                </div>
            </div>
            <div v-else class="mt-1.5 font-mono text-[10px] text-slate-600">No objects matched.</div>
        </div>
    </section>
</template>
