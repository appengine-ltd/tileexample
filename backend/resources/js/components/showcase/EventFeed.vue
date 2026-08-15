<script setup lang="ts">
import { inject } from 'vue';
import { consoleKey } from '@/composables/consoleKey';

const state = inject(consoleKey)!;

function timeLabel(iso: string): string {
    const date = new Date(iso);

    return date.toLocaleTimeString('en-GB', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    });
}

const ACTION_STYLE: Record<string, string> = {
    ENTER: 'text-teal-300 border-teal-400/30 bg-teal-400/10',
    EXIT: 'text-amber-300 border-amber-400/30 bg-amber-400/10',
    CROSS: 'text-rose-300 border-rose-400/30 bg-rose-400/10',
};
</script>

<template>
    <section class="flex min-h-0 flex-1 flex-col border-b border-border/70 max-h-[52vh] lg:max-h-none">
        <header class="flex items-center justify-between px-4 pt-3 pb-2">
            <h3 class="font-display text-[10px] font-medium tracking-[0.22em] text-slate-400 uppercase">
                Geofence events
            </h3>
            <span class="flex items-center gap-1.5 font-mono text-[9px] tracking-wider text-teal-300/70">
                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-teal-400" />
                REVERB LIVE
            </span>
        </header>

        <div class="min-h-0 flex-1 space-y-1 overflow-y-auto px-3 pb-3">
            <div
                v-for="event in state.events.value"
                :key="event.id"
                class="flex items-center gap-2 rounded-md border border-border/60 bg-card px-2.5 py-1.5 font-mono text-[10px] leading-none"
            >
                <span
                    class="inline-flex items-center rounded border px-1 py-0.5 text-[9px] font-medium tracking-wider"
                    :class="ACTION_STYLE[event.action] ?? 'text-slate-300 border-slate-400/30 bg-slate-400/10'"
                >
                    {{ event.action }}
                </span>
                <span class="truncate text-slate-200">{{ event.device }}</span>
                <span class="ml-auto flex items-center gap-1.5 text-slate-500">
                    <span class="h-1.5 w-1.5 rounded-sm" :style="{ background: event.color }" />
                    <span :style="{ color: event.color }">{{ event.fenceLabel }}</span>
                </span>
                <span class="text-slate-600">{{ timeLabel(event.time) }}</span>
            </div>

            <div v-if="state.events.value.length === 0" class="px-1 py-6 text-center">
                <p class="font-mono text-[10px] text-slate-600">
                    Waiting for a fence crossing…
                </p>
                <p class="mt-1 font-mono text-[9px] text-slate-700">
                    devices route through depot · delivery · no-fly
                </p>
            </div>
        </div>
    </section>
</template>
