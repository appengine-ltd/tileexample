import { ref } from 'vue';
import type { Ref } from 'vue';
import { ACTIVITY_SNIPPET } from '@/lib/snippets';
import type { Device, Fence, FenceEventPayload, SearchResult, ServerStatus } from '@/types';

export interface EventItem {
    id: number;
    device: string;
    fence: string;
    fenceLabel: string;
    action: string;
    coordinates: [number, number];
    time: string;
    color: string;
}

export interface QueryOutcome {
    type: string;
    command: string;
    results: SearchResult[];
    center: [number, number];
    radius?: number;
    bounds?: [number, number, number, number];
    error?: string;
    at: string;
}

export interface ConsoleState {
    ok: Ref<boolean>;
    devices: Ref<Device[]>;
    targets: Map<string, [number, number]>;
    fences: Ref<Fence[]>;
    events: Ref<EventItem[]>;
    status: Ref<ServerStatus | null>;
    query: Ref<QueryOutcome | null>;
    lastActivity: Ref<string>;
    flash: Ref<{ fence: string; action: string; at: number } | null>;
    center: Ref<{ lat: number; lng: number }>;
    tile38Version: Ref<string>;
    clientVersion: Ref<string>;
    count: Ref<number>;
    deviceById: (id: string) => Device | undefined;
    init: (initial: Partial<ServerStatus> & Record<string, unknown>) => void;
    poll: () => Promise<void>;
    runQuery: (type: string) => Promise<void>;
    pushEvent: (payload: FenceEventPayload) => void;
    setActivity: (activity: string) => void;
    fenceColor: (name: string) => string;
}

let eventId = 0;

const FENCE_ACTIONS: Record<string, string> = {
    enter: 'ENTER',
    exit: 'EXIT',
    cross: 'CROSS',
    outside: 'OUTSIDE',
    inside: 'INSIDE',
};

export function useConsole(): ConsoleState {
    const ok = ref(false);
    const devices = ref<Device[]>([]);
    const fences = ref<Fence[]>([]);
    const events = ref<EventItem[]>([]);
    const status = ref<ServerStatus | null>(null);
    const query = ref<QueryOutcome | null>(null);
    const lastActivity = ref('boot');
    const flash = ref<{ fence: string; action: string; at: number } | null>(null);
    const center = ref({ lat: 39.7392, lng: -104.9903 });
    const tile38Version = ref('');
    const clientVersion = ref('');
    const count = ref(0);

    const targets = new Map<string, [number, number]>();

    const deviceById = (id: string) => devices.value.find((device) => device.id === id);

    function init(initial: Partial<ServerStatus> & Record<string, unknown>): void {
        if (initial.center) {
            center.value = initial.center as { lat: number; lng: number };
        }

        if (typeof initial.tile38_version === 'string') {
            tile38Version.value = initial.tile38_version;
        }

        if (typeof initial.client_version === 'string') {
            clientVersion.value = initial.client_version;
        }

        if (typeof initial.count === 'number') {
            count.value = initial.count;
        }

        if (initial.ok !== undefined) {
            ok.value = Boolean(initial.ok);
        }

        const initialFences = (initial.fences ?? []) as Fence[];

        if (initialFences.length > 0) {
            fences.value = initialFences;
        }

        const initialDevices = (initial.devices ?? []) as Device[];

        if (initialDevices.length > 0) {
            devices.value = initialDevices.map((device) => ({ ...device }));

            for (const device of initialDevices) {
                targets.set(device.id, [...device.coordinates] as [number, number]);
            }
        }
    }

    async function poll(): Promise<void> {
        try {
            const response = await fetch('/api/fleet', { headers: { Accept: 'application/json' } });
            const data = (await response.json()) as ServerStatus;

            ok.value = Boolean(data.ok);
            count.value = data.count;
            status.value = data;

            if (data.fences && data.fences.length > 0) {
                fences.value = data.fences;
            }

            const incoming = new Map<string, Device>(data.devices.map((device) => [device.id, device]));

            for (const id of targets.keys()) {
                if (!incoming.has(id)) {
                    targets.delete(id);
                }
            }

            for (const device of data.devices) {
                targets.set(device.id, [...device.coordinates] as [number, number]);
            }

            devices.value = devices.value
                .filter((device) => incoming.has(device.id))
                .map((device) => {
                    const live = incoming.get(device.id);

                    return live ? { ...device, fields: live.fields, type: live.type } : device;
                });

            for (const device of data.devices) {
                if (!deviceById(device.id)) {
                    devices.value.push({ ...device });
                }
            }

            if (lastActivity.value === 'boot' || lastActivity.value === 'poll') {
                setActivity('poll');
            }
        } catch {
            ok.value = false;
        }
    }

    async function runQuery(type: string): Promise<void> {
        let payload: Record<string, unknown>;

        if (type === 'within') {
            payload = {
                type,
                bounds: {
                    south: center.value.lat - 0.012,
                    west: center.value.lng - 0.016,
                    north: center.value.lat + 0.012,
                    east: center.value.lng + 0.016,
                },
            };
        } else {
            payload = {
                type,
                lat: center.value.lat,
                lng: center.value.lng,
                radius: type === 'nearby' ? 1500 : 800,
            };
        }

        try {
            const response = await fetch('/api/fleet/search', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await response.json();

            query.value = {
                type,
                command: data.command ?? type.toUpperCase(),
                results: (data.results ?? []) as SearchResult[],
                center: [center.value.lng, center.value.lat],
                radius: type === 'nearby' ? 1500 : type === 'intersects' ? 800 : undefined,
                error: data.error,
                at: new Date().toISOString(),
            };

            setActivity(type);
        } catch (error) {
            query.value = {
                type,
                command: type.toUpperCase(),
                results: [],
                center: [center.value.lng, center.value.lat],
                error: error instanceof Error ? error.message : 'Request failed',
                at: new Date().toISOString(),
            };
        }
    }

    function pushEvent(payload: FenceEventPayload): void {
        const fence = fences.value.find((fence) => fence.name === payload.fence);
        const label = fence?.label ?? payload.fence;
        const color = fence?.color ?? '#2dd4bf';

        events.value.unshift({
            id: eventId++,
            device: payload.device,
            fence: payload.fence,
            fenceLabel: label,
            action: FENCE_ACTIONS[payload.action] ?? payload.action.toUpperCase(),
            coordinates: payload.coordinates,
            time: new Date().toISOString(),
            color,
        });

        if (events.value.length > 60) {
            events.value.pop();
        }

        flash.value = { fence: payload.fence, action: payload.action, at: Date.now() };

        setActivity('fence');
    }

    function setActivity(activity: string): void {
        if (ACTIVITY_SNIPPET[activity]) {
            lastActivity.value = activity;
        }
    }

    const fenceColor = (name: string) => fences.value.find((fence) => fence.name === name)?.color ?? '#2dd4bf';

    // Continuous motion: interpolate devices toward their latest server target.
    const rafLoop = (): void => {
        for (const device of devices.value) {
            const target = targets.get(device.id);

            if (!target) {
                continue;
            }

            const [tx, ty] = target;
            const [cx, cy] = device.coordinates;
            const dx = tx - cx;
            const dy = ty - cy;
            const step = 0.12;

            if (Math.abs(dx) + Math.abs(dy) > 1e-9) {
                device.coordinates = [cx + dx * step, cy + dy * step];
            }
        }

        requestAnimationFrame(rafLoop);
    };

    if (typeof window !== 'undefined') {
        requestAnimationFrame(rafLoop);
    }

    return {
        ok,
        devices,
        targets,
        fences,
        events,
        status,
        query,
        lastActivity,
        flash,
        center,
        tile38Version,
        clientVersion,
        count,
        deviceById,
        init,
        poll,
        runQuery,
        pushEvent,
        setActivity,
        fenceColor,
    };
}
