<script setup lang="ts">
import { inject, computed } from 'vue';
import { consoleKey } from '@/composables/consoleKey';

const state = inject(consoleKey)!;

const memory = computed(() => {
    const bytes = state.status.value?.server.memory;

    if (!bytes) {
        return null;
    }

    const mb = Number(bytes) / 1024 / 1024;

    return `${mb.toFixed(1)} MB`;
});

const uptime = computed(() => {
    const seconds = state.status.value?.server.uptime_seconds;

    if (!seconds) {
        return null;
    }

    const mins = Math.floor(seconds / 60);

    return `${mins}m`;
});

const lastEvent = computed(() => state.events.value[0] ?? null);
</script>

<template>
    <section class="border-b border-border/70">
        <header class="flex items-center justify-between px-4 pt-3 pb-2">
            <h3 class="font-display text-[10px] font-medium tracking-[0.22em] text-slate-400 uppercase">
                Instrument
            </h3>
            <span class="font-mono text-[9px] tracking-wider text-slate-600">
                POLL 1.2s
            </span>
        </header>

        <div class="grid grid-cols-2 gap-px bg-border/50 px-4 pb-3">
            <div class="bg-card py-1.5">
                <div class="font-mono text-[9px] tracking-wider text-slate-500">STATUS</div>
                <div class="flex items-center gap-1.5 font-mono text-sm">
                    <span
                        class="h-1.5 w-1.5 rounded-full"
                        :class="state.ok.value ? 'bg-teal-400' : 'bg-rose-500'"
                    />
                    <span :class="state.ok.value ? 'text-teal-300' : 'text-rose-400'">
                        {{ state.ok.value ? 'HEALTHY' : 'OFFLINE' }}
                    </span>
                </div>
            </div>
            <div class="bg-card py-1.5">
                <div class="font-mono text-[9px] tracking-wider text-slate-500">TILE38</div>
                <div class="font-mono text-sm text-teal-200">
                    {{ state.tile38Version.value || '—' }}
                </div>
            </div>
            <div class="bg-card py-1.5">
                <div class="font-mono text-[9px] tracking-wider text-slate-500">OBJECTS</div>
                <div class="font-mono text-sm text-teal-200">
                    {{ state.count.value }}
                </div>
            </div>
            <div class="bg-card py-1.5">
                <div class="font-mono text-[9px] tracking-wider text-slate-500">CLIENT</div>
                <div class="font-mono text-sm text-teal-200">
                    v{{ state.clientVersion.value || '—' }}
                </div>
            </div>
            <div class="bg-card py-1.5">
                <div class="font-mono text-[9px] tracking-wider text-slate-500">MEM</div>
                <div class="font-mono text-sm text-slate-300">
                    {{ memory ?? '—' }}
                </div>
            </div>
            <div class="bg-card py-1.5">
                <div class="font-mono text-[9px] tracking-wider text-slate-500">UPTIME</div>
                <div class="font-mono text-sm text-slate-300">
                    {{ uptime ?? '—' }}
                </div>
            </div>
        </div>

        <div v-if="lastEvent" class="flex items-center gap-2 border-t border-border/60 px-4 py-2 font-mono text-[10px]">
            <span class="text-slate-500">LAST</span>
            <span class="text-amber-300">{{ lastEvent.action }}</span>
            <span class="text-slate-300">{{ lastEvent.device }}</span>
            <span class="text-slate-500">·</span>
            <span :style="{ color: lastEvent.color }">{{ lastEvent.fenceLabel }}</span>
        </div>
    </section>
</template>
