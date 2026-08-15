import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { ref } from 'vue';
import CodeRail from '@/components/showcase/CodeRail.vue';
import EventFeed from '@/components/showcase/EventFeed.vue';
import { consoleKey } from '@/composables/consoleKey';
import type { ConsoleState } from '@/composables/useConsole';

function stubConsole(overrides: Partial<ConsoleState> = {}): ConsoleState {
    return {
        ok: ref(true),
        devices: ref([]),
        targets: new Map(),
        fences: ref([]),
        events: ref([]),
        status: ref(null),
        query: ref(null),
        lastActivity: ref('boot'),
        flash: ref(null),
        center: ref({ lat: 39.7392, lng: -104.9903 }),
        tile38Version: ref('1.38.0'),
        clientVersion: ref('1.0.0'),
        count: ref(0),
        deviceById: () => undefined,
        init: () => {},
        poll: async () => {},
        runQuery: async () => {},
        pushEvent: () => {},
        setActivity: () => {},
        fenceColor: () => '#2dd4bf',
        ...overrides,
    };
}

function mountWith(stub: ConsoleState, component: typeof EventFeed) {
    return mount(component, {
        global: {
            provide: { [consoleKey as symbol]: stub },
        },
    });
}

describe('EventFeed', () => {
    it('renders the empty state before any events arrive', () => {
        const wrapper = mountWith(stubConsole(), EventFeed);
        expect(wrapper.text()).toContain('Waiting for a fence crossing');
    });

    it('renders each geofence event with device, action and fence label', () => {
        const console = stubConsole({
            events: ref([
                {
                    id: 1,
                    device: 'drone-01',
                    fence: 'fence-no-fly',
                    fenceLabel: 'No-fly zone',
                    action: 'ENTER',
                    coordinates: [-104.98, 39.75],
                    time: '2026-08-14T12:00:00Z',
                    color: '#f87171',
                },
            ]),
        });

        const wrapper = mountWith(console, EventFeed);

        expect(wrapper.text()).toContain('ENTER');
        expect(wrapper.text()).toContain('drone-01');
        expect(wrapper.text()).toContain('No-fly zone');
    });
});

describe('CodeRail', () => {
    it('shows the connect snippet on boot', () => {
        const wrapper = mountWith(stubConsole(), CodeRail);
        expect(wrapper.text()).toContain('Connect');
        expect(wrapper.text()).toContain("new Tile38('127.0.0.1', 9851)");
    });

    it('switches to the NEARBY snippet after a nearby query', () => {
        const console = stubConsole({ lastActivity: ref('nearby') });
        const wrapper = mountWith(console, CodeRail);
        expect(wrapper.text()).toContain('NEARBY SEARCH');
        expect(wrapper.text()).toContain("->nearby(");
    });

    it('switches to the geofence snippet when a fence event fires', () => {
        const console = stubConsole({ lastActivity: ref('fence') });
        const wrapper = mountWith(console, CodeRail);
        expect(wrapper.text()).toContain('GEOFENCE WEBHOOK');
        expect(wrapper.text()).toContain('detect');
    });
});
