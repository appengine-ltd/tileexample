<script setup lang="ts">
import { highlightPhp, highlightShell } from '@/lib/php';

const INSTALL = `composer require ronappleton/tile38-php-client`;

const QUICKSTART = `use Ronappleton\Tile38PhpClient\Clients\Tile38;
use Ronappleton\Tile38PhpClient\Commands\Objects\Point;

$tile38 = new Tile38('127.0.0.1', 9851);

$tile38->set('fleet', 'truck1', Point::make(33.5123, -112.2693))
    ->field('speed', 90)
    ->execute();

$nearby = $tile38->nearby('fleet', Point::make(33.462, -112.268, 6000))
    ->limit(10)
    ->distance()
    ->points()
    ->execute();`;

const VERSIONS = ['1.13.0', '1.17.0', '1.22.0', '1.25.0', '1.30.0', '1.33.0', '1.38.0'];
</script>

<template>
    <section class="border-b border-border/70 bg-card">
        <div class="mx-auto max-w-6xl px-6 py-16">
            <div class="mb-10 max-w-2xl">
                <div class="mb-3 font-mono text-[10px] tracking-[0.28em] text-teal-300/80">
                    GET STARTED
                </div>
                <h2 class="font-display text-3xl font-semibold tracking-tight text-slate-100 sm:text-4xl">
                    Run it in two commands
                </h2>
                <p class="mt-3 font-sans text-sm leading-relaxed text-slate-400">
                    A fluent API over Tile38's real-time geospatial engine. PHP 8.3+, one dependency, and a
                    full integration suite behind every command.
                </p>
            </div>

            <div class="grid min-w-0 gap-6 lg:grid-cols-2">
                <div class="min-w-0">
                    <div class="mb-2 font-mono text-[9px] tracking-[0.24em] text-slate-500">TERMINAL</div>
                    <div class="overflow-hidden rounded-lg border border-border/70 bg-[#0a1211]">
                        <pre class="overflow-x-auto p-4 font-mono text-[11.5px] leading-relaxed whitespace-pre text-slate-300"><code v-html="highlightShell(INSTALL)" /></pre>
                    </div>

                    <div class="mt-8 mb-2 font-mono text-[9px] tracking-[0.24em] text-slate-500">QUICK START</div>
                    <div class="overflow-hidden rounded-lg border border-border/70 bg-[#0a1211]">
                        <pre class="overflow-x-auto p-4 font-mono text-[11.5px] leading-relaxed whitespace-pre text-slate-300"><code v-html="highlightPhp(QUICKSTART)" /></pre>
                    </div>
                </div>

                <div class="flex min-w-0 flex-col justify-between gap-8">
                    <div>
                        <div class="mb-3 font-mono text-[9px] tracking-[0.24em] text-slate-500">TESTED AGAINST</div>
                        <div class="flex flex-wrap gap-2">
                            <span
                                v-for="version in VERSIONS"
                                :key="version"
                                class="rounded border border-teal-400/25 bg-teal-400/5 px-2.5 py-1 font-mono text-[10px] text-teal-200/80"
                            >
                                {{ version }}
                            </span>
                        </div>
                        <p class="mt-3 font-sans text-[12px] leading-relaxed text-slate-500">
                            Every command ships with a Docker-based integration suite that runs against
                            seven Tile38 releases — the same tooling this showcase uses.
                        </p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <a
                            href="https://github.com/appengine-ltd/tile38-php-client"
                            target="_blank"
                            rel="noopener"
                            class="group flex items-center justify-between rounded-md border border-border/70 bg-background px-4 py-3 transition-colors hover:border-teal-400/40"
                        >
                            <span class="font-mono text-[11px] tracking-wider text-slate-300 group-hover:text-teal-200">
                                SOURCE
                            </span>
                            <span class="text-slate-500 group-hover:text-teal-300">↗</span>
                        </a>
                        <a
                            href="https://packagist.org/packages/ronappleton/tile38-php-client"
                            target="_blank"
                            rel="noopener"
                            class="group flex items-center justify-between rounded-md border border-border/70 bg-background px-4 py-3 transition-colors hover:border-teal-400/40"
                        >
                            <span class="font-mono text-[11px] tracking-wider text-slate-300 group-hover:text-teal-200">
                                PACKAGIST
                            </span>
                            <span class="text-slate-500 group-hover:text-teal-300">↗</span>
                        </a>
                        <a
                            href="http://localhost:3000"
                            class="group flex items-center justify-between rounded-md border border-border/70 bg-background px-4 py-3 transition-colors hover:border-teal-400/40"
                        >
                            <span class="font-mono text-[11px] tracking-wider text-slate-300 group-hover:text-teal-200">
                                DOCS
                            </span>
                            <span class="text-slate-500 group-hover:text-teal-300">↗</span>
                        </a>
                        <a
                            href="https://tile38.com"
                            target="_blank"
                            rel="noopener"
                            class="group flex items-center justify-between rounded-md border border-border/70 bg-background px-4 py-3 transition-colors hover:border-teal-400/40"
                        >
                            <span class="font-mono text-[11px] tracking-wider text-slate-300 group-hover:text-teal-200">
                                TILE38
                            </span>
                            <span class="text-slate-500 group-hover:text-teal-300">↗</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
