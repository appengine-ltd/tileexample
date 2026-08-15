<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- The showcase is dark-first: force the survey ground before paint. --}}
        <script>
            (function() {
                document.documentElement.classList.add('dark');
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: #0a1211;
            }

            html.dark {
                background-color: #0a1211;
            }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <!--
            DESIGN CONTRACT — seed key b69b5b94
            THESIS: The console IS the proof. A control-tower instrument over a
              live Tile38 fleet; refuses the category default of a hero map with
              marketing copy.
            OWN-WORLD: survey-teal on near-black, amber survey accents, rotating
              radar rings + sweep, topographic contour linework, Familjen Grotesk
              / IBM Plex Sans / JetBrains Mono.
            STORY: A visitor watches a real fleet move and cross real geofences,
              reads the exact client call behind every effect, and leaves ready
              to `composer require ronappleton/tile38-php-client`.
            FIRST VIEWPORT: a full-height control tower — the map scope with radar
              rings and a rotating sweep on the left, the instrument rail (status,
              live geofence events, query console) on the right.
            FORM: control-tower / radar console; grounded surface candidate 3;
              seed key b69b5b94.
            FINISH: unreviewed and undocumented is unfinished; this build ends
              with the finish review, the verdict, and DESIGN.md
        -->
        <x-inertia::app />
    </body>
</html>
