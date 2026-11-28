<script setup lang="ts">
const LINKS = [
    { href: 'https://github.com/appengine-ltd/tile38-php-client', label: 'tile38-php-client' },
    { href: 'https://github.com/appengine-ltd/php-geojson', label: 'php-geojson' },
    { href: 'https://packagist.org/packages/ronappleton/tile38-php-client', label: 'Packagist' },
    { href: 'https://tile38.com', label: 'Tile38' },
    { href: 'http://localhost:3000', label: 'Documentation' },
];
</script>

<template>
    <footer class="bg-background">
        <div class="mx-auto max-w-6xl px-6 py-12">
            <div class="flex flex-col gap-8 md:flex-row md:items-start md:justify-between">
                <div class="max-w-sm">
                    <div class="flex items-center gap-2.5">
                        <svg width="22" height="22" viewBox="0 0 26 26" class="shrink-0" aria-hidden="true">
                            <rect x="1" y="1" width="24" height="24" rx="6" fill="#0d1615" stroke="rgba(45,212,191,0.7)" />
                            <g fill="none" stroke="rgba(45,212,191,0.75)" stroke-width="1.2">
                                <path d="M5 17 Q 13 9 21 17" />
                                <path d="M8 20 Q 13 14 18 20" />
                                <path d="M5 14 Q 13 5 21 14" />
                            </g>
                            <circle cx="18" cy="8" r="1.6" fill="#fbbf24" />
                        </svg>
                        <div class="leading-none">
                            <div class="font-display text-[12px] font-semibold text-slate-100">tile38-php-client</div>
                            <div class="mt-0.5 font-mono text-[8px] tracking-[0.24em] text-teal-300/70">
                                LIVE FIELD CONSOLE
                            </div>
                        </div>
                    </div>
                    <p class="mt-4 font-sans text-[12px] leading-relaxed text-slate-500">
                        An example application demonstrating the client in action. The fleet, fences and
                        telemetry on this page are synthetic and generated locally — Tile38 is the real
                        data store.
                    </p>
                </div>

                <div class="flex flex-wrap gap-x-8 gap-y-3">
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
                </div>
            </div>

            <div class="mt-10 flex flex-col gap-2 border-t border-border/60 pt-6 sm:flex-row sm:items-center sm:justify-between">
                <span class="font-mono text-[9px] tracking-wider text-slate-600">
                    © {{ new Date().getFullYear() }} RON APPLETON · MIT
                </span>
                <span class="font-mono text-[9px] tracking-wider text-slate-600">
                    LARAVEL 13 · VUE 3 · MAPLIBRE GL · TILE38 1.38
                </span>
            </div>
        </div>
    </footer>
</template>
