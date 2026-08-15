<script setup lang="ts">
import { computed, inject } from 'vue';
import { consoleKey } from '@/composables/consoleKey';
import { highlightPhp, highlightShell } from '@/lib/php';
import { ACTIVITY_SNIPPET, SNIPPETS  } from '@/lib/snippets';
import type {Snippet} from '@/lib/snippets';

const state = inject(consoleKey)!;

const current = computed<Snippet>(() => {
    const activity = state.lastActivity.value;
    const snippetId = ACTIVITY_SNIPPET[activity] ?? activity;

    return SNIPPETS[snippetId] ?? SNIPPETS.connect;
});

const highlighted = computed(() => {
    const snippet = current.value;

    return snippet.lang === 'php' ? highlightPhp(snippet.code) : highlightShell(snippet.code);
});

const activityLabel = computed(() => {
    const labels: Record<string, string> = {
        boot: 'CLIENT BOOT',
        poll: 'LIVE POSITION WRITE',
        fence: 'GEOFENCE WEBHOOK',
        nearby: 'NEARBY SEARCH',
        within: 'WITHIN SEARCH',
        intersects: 'INTERSECTS SEARCH',
        scan: 'SCAN',
        webhook: 'INBOUND HOOK',
    };

    return labels[state.lastActivity.value] ?? 'CLIENT';
});
</script>

<template>
    <section class="flex flex-col bg-card">
        <header class="flex items-center justify-between px-4 pt-3 pb-2">
            <h3 class="font-display text-[10px] font-medium tracking-[0.22em] text-slate-400 uppercase">
                The code behind it
            </h3>
            <span class="font-mono text-[9px] tracking-wider text-teal-300/70">{{ activityLabel }}</span>
        </header>

        <div class="min-w-0 px-3 pb-3">
            <div class="overflow-hidden rounded-md border border-border/70 bg-[#0a1211]">
                <div class="flex items-center gap-1.5 border-b border-border/50 px-3 py-2">
                    <span class="h-2 w-2 rounded-full bg-rose-500/70" />
                    <span class="h-2 w-2 rounded-full bg-amber-400/70" />
                    <span class="h-2 w-2 rounded-full bg-teal-400/70" />
                    <span class="ml-2 font-mono text-[9px] tracking-wider text-slate-500">
                        {{ current.title }}
                    </span>
                </div>
                <pre
                    class="overflow-x-auto px-3 py-3 font-mono text-[10.5px] leading-relaxed whitespace-pre text-slate-300"
                ><code v-html="highlighted" /></pre>
            </div>
            <p class="mt-2 font-sans text-[10px] leading-relaxed text-slate-500">
                {{ current.caption }}
            </p>
        </div>
    </section>
</template>
