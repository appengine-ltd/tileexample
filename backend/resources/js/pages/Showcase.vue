<script setup lang="ts">
import { onBeforeUnmount, onMounted, provide } from 'vue';
import { consoleKey } from '@/composables/consoleKey';
import { useConsole } from '@/composables/useConsole';
import ShowcaseLayout from '@/layouts/ShowcaseLayout.vue';
import { createEcho } from '@/lib/echo';
import type { FenceEventPayload } from '@/types';

const props = defineProps<{
    initial: Record<string, unknown>;
}>();

const console = useConsole();

provide(consoleKey, console);

let pollId: number | undefined;
let channel: ReturnType<ReturnType<typeof createEcho>['channel']> | undefined;

onMounted(() => {
    document.documentElement.classList.add('dark');

    console.init(props.initial);
    void console.poll();

    pollId = window.setInterval(() => void console.poll(), 1200);

    channel = createEcho().channel('fleet');
    channel.listen('FenceEvent', (payload: FenceEventPayload) => {
        console.pushEvent(payload);
    });
});

onBeforeUnmount(() => {
    if (pollId !== undefined) {
        window.clearInterval(pollId);
    }

    channel?.stopListening('FenceEvent');
});
</script>

<template>
    <ShowcaseLayout />
</template>
