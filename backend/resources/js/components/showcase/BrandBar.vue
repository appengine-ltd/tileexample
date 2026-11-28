<script setup lang="ts">
import { ref } from 'vue';

const copied = ref(false);

const LINKS = [
    { href: 'https://github.com/appengine-ltd/tile38-php-client', label: 'GitHub' },
    { href: 'https://packagist.org/packages/ronappleton/tile38-php-client', label: 'Packagist' },
    { href: 'http://localhost:3000', label: 'Docs' },
];

async function copyInstall(): Promise<void> {
    try {
        await navigator.clipboard.writeText('composer require ronappleton/tile38-php-client');
        copied.value = true;
        setTimeout(() => {
            copied.value = false;
        }, 1600);
    } catch {
        // clipboard unavailable
    }
}
</script>

<template>
    <header
        class="flex h-12 shrink-0 items-center justify-between border-b border-border/70 bg-card px-4"
    >
        <div class="flex items-center gap-3">
            <svg
                width="26"
                height="26"
                viewBox="0 0 26 26"
                class="shrink-0"
                aria-hidden="true"
            >
                <rect
                    x="1"
                    y="1"
                    width="24"
                    height="24"
                    rx="6"
                    fill="#0d1615"
                    stroke="rgba(45,212,191,0.7)"
                />
                <g fill="none" stroke="rgba(45,212,191,0.75)" stroke-width="1.2">
                    <path d="M5 17 Q 13 9 21 17" />
                    <path d="M8 20 Q 13 14 18 20" />
                    <path d="M5 14 Q 13 5 21 14" />
                </g>
                <circle cx="18" cy="8" r="1.6" fill="#fbbf24" />
            </svg>
            <div class="leading-none">
                <div class="font-display text-[13px] font-semibold tracking-tight text-slate-100">
                    tile38-php-client
                </div>
                <div class="mt-0.5 font-mono text-[9px] tracking-[0.24em] text-teal-300/70">
                    LIVE FIELD CONSOLE
                </div>
            </div>
        </div>

        <div class="flex items-center gap-4">
            <nav class="hidden items-center gap-4 md:flex">
                <a
                    v-for="link in LINKS"
                    :key="link.label"
                    :href="link.href"
                    target="_blank"
                    rel="noopener"
                    class="font-mono text-[10px] tracking-wider text-slate-400 transition-colors hover:text-teal-300"
                >
                    {{ link.label }}
                </a>
            </nav>
            <button
                class="group flex items-center gap-2 rounded-md border border-teal-400/40 bg-teal-400/10 px-3 py-1.5 font-mono text-[10px] tracking-wider text-teal-200 transition-colors hover:bg-teal-400/20"
                @click="copyInstall"
            >
                <span class="hidden sm:inline">$ composer require ronappleton/tile38-php-client</span>
                <span class="sm:hidden">composer require</span>
                <span class="text-teal-300/70">
                    {{ copied ? 'COPIED' : 'COPY' }}
                </span>
            </button>
        </div>
    </header>
</template>
