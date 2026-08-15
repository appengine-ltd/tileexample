<script setup lang="ts">
import BrandBar from '@/components/showcase/BrandBar.vue';
import CapabilitiesSection from '@/components/showcase/CapabilitiesSection.vue';
import CodeRail from '@/components/showcase/CodeRail.vue';
import ConsoleScope from '@/components/showcase/ConsoleScope.vue';
import EventFeed from '@/components/showcase/EventFeed.vue';
import InstallSection from '@/components/showcase/InstallSection.vue';
import PipelineSection from '@/components/showcase/PipelineSection.vue';
import QueryConsole from '@/components/showcase/QueryConsole.vue';
import SiteFooter from '@/components/showcase/SiteFooter.vue';
import StatusPanel from '@/components/showcase/StatusPanel.vue';
</script>

<template>
    <!--
    DESIGN CONTRACT — seed key b69b5b94
    THESIS: The console IS the proof. A control-tower instrument over a live
      Tile38 fleet; refuses the category default of a hero map with marketing copy.
    OWN-WORLD: survey-teal on near-black, amber survey accents, rotating radar
      rings + sweep, topographic contour linework, Familjen Grotesk / IBM Plex
      Sans / JetBrains Mono.
    STORY: A visitor watches a real fleet move and cross real geofences, reads
      the exact client call behind every effect, and leaves ready to
      `composer require ronappleton/tile38-php-client`.
    FIRST VIEWPORT: a full-height control tower — the map scope with radar
      rings and a rotating sweep on the left, the instrument rail (status,
      live geofence events, query console) on the right.
    FORM: control-tower / radar console; grounded surface candidate 3; seed key
      b69b5b94.
    FINISH: unreviewed and undocumented is unfinished; this build ends with the
      finish review, the verdict, and DESIGN.md
    -->
    <div class="min-h-screen bg-background text-foreground">
        <!-- First viewport: the instrument -->
        <div class="flex flex-col lg:h-screen">
            <BrandBar />
            <div class="flex min-h-0 flex-1 flex-col lg:flex-row">
                <main class="relative min-w-0 h-[60vh] lg:h-auto lg:flex-1">
                    <ConsoleScope />
                </main>
                <aside class="flex w-full shrink-0 flex-col border-l-0 border-t border-border/70 bg-background lg:w-[380px] lg:border-t-0 lg:border-l">
                    <StatusPanel />
                    <EventFeed />
                    <QueryConsole />
                </aside>
            </div>
        </div>

        <!-- The code behind it -->
        <div class="border-t border-border/70 bg-card">
            <CodeRail />
        </div>

        <PipelineSection />
        <CapabilitiesSection />
        <InstallSection />
        <SiteFooter />
    </div>
</template>
