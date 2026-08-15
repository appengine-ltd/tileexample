import { describe, expect, it } from 'vitest';
import { ACTIVITY_SNIPPET, SNIPPETS } from '@/lib/snippets';

describe('snippets', () => {
    it('maps every live activity to an existing snippet', () => {
        for (const [activity, snippetId] of Object.entries(ACTIVITY_SNIPPET)) {
            expect(SNIPPETS[snippetId], `activity ${activity} -> ${snippetId}`).toBeDefined();
        }
    });

    it('shows the client connect snippet by default', () => {
        expect(SNIPPETS.connect.code).toContain("new Tile38('127.0.0.1', 9851)");
    });

    it('shows the real-time geofencing snippet with FENCE + DETECT', () => {
        expect(SNIPPETS.fence.code).toContain("->fence()");
        expect(SNIPPETS.fence.code).toContain("detect('enter,exit,cross')");
    });

    it('covers every search command the console can run', () => {
        expect(SNIPPETS.nearby.code).toContain("->nearby(");
        expect(SNIPPETS.within.code).toContain("->within(");
        expect(SNIPPETS.intersects.code).toContain("->intersects(");
        expect(SNIPPETS.scan.code).toContain("->scan(");
    });

    it('labels every snippet with a caption', () => {
        for (const snippet of Object.values(SNIPPETS)) {
            expect(snippet.caption.length, `${snippet.id} caption`).toBeGreaterThan(10);
        }
    });
});
