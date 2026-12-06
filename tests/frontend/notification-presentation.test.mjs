import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createNotificationTracker, notificationPresentation } from '../../resources/js/Components/Account/notificationPresentation.mjs';

test('notification categories use their own branding and old entries have a safe fallback', () => {
    assert.deepEqual(notificationPresentation({ service: 'spaces' }), { label: 'Aadi Properties', icon: 'spaces' });
    assert.deepEqual(notificationPresentation({ service: 'haul' }), { label: 'Aadi Vehicles', icon: 'haul' });
    assert.deepEqual(notificationPresentation({ href: '/offers/raketeer/123' }), { label: 'Aadi Rakets', icon: 'raketeer' });
    assert.deepEqual(notificationPresentation({ service: 'unknown' }), { label: 'Aadi', icon: 'info' });
});

test('only new unread notifications are presented once, oldest first', () => {
    const track = createNotificationTracker();
    const old = { id: 'old', read: false };
    const first = { id: 'first', read: false };
    const second = { id: 'second', read: false };
    const alreadyRead = { id: 'read', read: true };
    assert.deepEqual(track([old]), []);
    assert.deepEqual(track([second, first, alreadyRead, old]), [first, second]);
    assert.deepEqual(track([second, first, { ...alreadyRead, read: false }, old]), []);
});
