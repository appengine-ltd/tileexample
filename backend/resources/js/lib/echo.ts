import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

declare global {
    interface Window {
        Echo?: Echo<any>;
        Pusher?: typeof Pusher;
    }
}

let instance: Echo<any> | null = null;

export function createEcho(): Echo<any> {
    if (instance) {
        return instance;
    }

    window.Pusher = Pusher;

    instance = new Echo({
        broadcaster: 'reverb',
        key: import.meta.env.VITE_REVERB_APP_KEY ?? 'tileexample-key',
        wsHost: import.meta.env.VITE_REVERB_HOST ?? '127.0.0.1',
        wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 8080),
        forceTLS: false,
        enabledTransports: ['ws', 'wss'],
        namespace: 'App.Events',
    });

    return instance;
}
