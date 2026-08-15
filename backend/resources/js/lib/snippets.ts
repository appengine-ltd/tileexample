export type SnippetLang = 'php' | 'bash';

export interface Snippet {
    id: string;
    title: string;
    caption: string;
    lang: SnippetLang;
    code: string;
}

export const SNIPPETS: Record<string, Snippet> = {
    connect: {
        id: 'connect',
        title: 'Connect',
        caption: 'One client. OUTPUT json keeps replies machine-readable.',
        lang: 'php',
        code: `$tile38 = new Tile38('127.0.0.1', 9851);

// Fluent commands talk straight to the server.
$tile38->output('json');`,
    },

    write: {
        id: 'write',
        title: 'Write a live position',
        caption: 'The simulator writes every device position with its telemetry fields.',
        lang: 'php',
        code: `$tile38->set('fleet', 'drone-01', Point::make(39.7465, -104.9960))
    ->field('speed_kmh', 42)
    ->field('battery', 68.4)
    ->field('heading', 214.0)
    ->execute();`,
    },

    fence: {
        id: 'fence',
        title: 'Geofence webhook',
        caption: 'A fence is a WITHIN search with FENCE + DETECT. Tile38 POSTs to Laravel on every enter/exit/cross.',
        lang: 'php',
        code: `$tile38->sethook(
    'fence-delivery',                    // webhook name
    'https://app.example.com/hooks/tile38', // endpoint
    'WITHIN',                            // search type
    'fleet',                             // key to watch
    GeoJson::make($deliveryZone),        // php-geojson polygon
)
    ->fence()
    ->detect('enter,exit,cross')
    ->execute();`,
    },

    nearby: {
        id: 'nearby',
        title: 'NEARBY',
        caption: 'Order objects by distance from a point, with distance in the reply.',
        lang: 'php',
        code: `$result = $tile38->nearby('fleet', Point::make(39.7392, -104.9903, 1000))
    ->limit(100)
    ->distance()
    ->points()
    ->execute();`,
    },

    within: {
        id: 'within',
        title: 'WITHIN',
        caption: 'Objects fully inside a BOUNDS or polygon area.',
        lang: 'php',
        code: `$result = $tile38->within(
    'fleet',
    Bounds::make(39.7260, -104.9825, 39.7315, -104.9725),
)
    ->limit(100)
    ->distance()
    ->points()
    ->execute();`,
    },

    intersects: {
        id: 'intersects',
        title: 'INTERSECTS',
        caption: 'Objects whose geometry crosses a search area.',
        lang: 'php',
        code: `$result = $tile38->intersects('fleet', Circle::make(39.7392, -104.9903, 800))
    ->limit(100)
    ->distance()
    ->points()
    ->execute();`,
    },

    scan: {
        id: 'scan',
        title: 'SCAN',
        caption: 'Stream every object in a key, optionally filtered by MATCH / WHERE.',
        lang: 'php',
        code: `$result = $tile38->scan('fleet')
    ->match('truck*')
    ->objects()
    ->execute();`,
    },

    install: {
        id: 'install',
        title: 'Install',
        caption: 'Drop-in for any PHP >= 8.1 app with ext-redis.',
        lang: 'bash',
        code: `composer require ronappleton/tile38-php-client

# PHP >= 8.1 · ext-redis · php-geojson (bundled)`,
    },

    quickstart: {
        id: 'quickstart',
        title: 'Quick start',
        caption: 'The whole demo — write a point, search it, fence it — in a few fluent lines.',
        lang: 'php',
        code: `use Ronappleton\Tile38PhpClient\Clients\Tile38;
use Ronappleton\Tile38PhpClient\Commands\Objects\Point;

$tile38 = new Tile38('127.0.0.1', 9851);

$tile38->set('fleet', 'truck1', Point::make(33.5123, -112.2693))
    ->field('speed', 90)
    ->execute();

$nearby = $tile38->nearby('fleet', Point::make(33.462, -112.268, 6000))
    ->limit(10)
    ->distance()
    ->points()
    ->execute();`,
    },

    scripting: {
        id: 'scripting',
        title: 'Lua scripting',
        caption: 'Run server-side scripts for multi-step logic in one round trip.',
        lang: 'php',
        code: `$result = $tile38->eval(<<<'LUA'
    return KEYS[1]
LUA, ['fleet'], 1, 0)->execute();`,
    },

    replication: {
        id: 'replication',
        title: 'Replication',
        caption: 'Follow a leader for horizontally-scaled geospatial reads.',
        lang: 'php',
        code: `$tile38->follow('leader-host', 9851)->execute();`,
    },

    hook: {
        id: 'hook',
        title: 'Inbound webhook',
        caption: 'Laravel receives Tile38 POSTs and fans out to the browser over Reverb.',
        lang: 'php',
        code: `// routes/api.php
Route::post('/hooks/tile38', Tile38HookController::class);

// Tile38HookController
FenceEvent::dispatch(
    device: $event['id'],
    fence: $event['hook'],
    action: $event['detect'],
    coordinates: $event['object']['coordinates'],
);`,
    },
};

/** Which snippet answers a given activity id. */
export const ACTIVITY_SNIPPET: Record<string, string> = {
    boot: 'connect',
    poll: 'write',
    fence: 'fence',
    nearby: 'nearby',
    within: 'within',
    intersects: 'intersects',
    scan: 'scan',
    webhook: 'hook',
};
