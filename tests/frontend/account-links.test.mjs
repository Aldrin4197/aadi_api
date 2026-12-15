import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { accountLinks, isActiveLink, mobileAccountLinks, mobileQuickLinks } from '../../resources/js/Components/Account/accountLinks.mjs';

const labels = links => links.map(link => link.label);

test('everyone gets the map, saved listings, profile and a way to become a provider', () => {
    for (const options of [undefined, {}, { isProvider: false }]) {
        const links = accountLinks(options);
        assert.deepEqual(labels(links), ['Map', 'Feed', 'Saved listings', 'Inbox', 'Calendar', 'Profile', 'Settings', 'App feedback', 'Become a provider']);
        assert.equal(links[0].href, '/explore');
        assert.ok(links.every(link => link.section !== 'provider'));
    }
});

test('provider tools appear only for approved providers', () => {
    const links = accountLinks({ isProvider: true });
    assert.deepEqual(labels(links), ['Map', 'Feed', 'Saved listings', 'Inbox', 'Calendar', 'Profile', 'Settings', 'App feedback', 'Provider roles', 'Dashboard', 'My listings', 'Rentals & jobs']);
    assert.deepEqual(links.filter(link => link.section === 'provider').map(link => link.href), ['/dashboard', '/my-listings', '/provider/records']);
});

test('active link matching covers nested pages without matching lookalike paths', () => {
    const [map, feed, saved, inbox, calendar, , settings, feedback, roles] = accountLinks();
    assert.equal(isActiveLink('/explore', map), true);
    assert.equal(feed.href, '/wanted');
    assert.equal(isActiveLink('/wanted', feed), true);
    assert.equal(isActiveLink('/saved-listings', saved), true);
    assert.equal(isActiveLink('/saved-listings-extra', saved), false);
    assert.equal(isActiveLink('/requests', inbox), true);
    assert.equal(isActiveLink('/messages/123', inbox), true);
    assert.equal(isActiveLink('/requests-extra', inbox), false);
    assert.equal(isActiveLink('/messages-extra', inbox), false);
    assert.equal(isActiveLink('/calendar', calendar), true);
    assert.equal(isActiveLink('/provider-applications/haul', roles), true);
    assert.equal(isActiveLink('/profile', roles), false);
    assert.equal(isActiveLink('/settings', settings), true);
    assert.equal(isActiveLink('/app-feedback', feedback), true);
});

test('mobile tabs keep core destinations visible and expose role-aware quick navigation', () => {
    for (const isProvider of [false, true]) {
        const links = mobileAccountLinks({ isProvider });
        assert.deepEqual(labels(links), ['Map', 'Saved', 'Inbox', 'Feed', isProvider ? 'Manage' : 'More']);
        assert.deepEqual(links.slice(0, 4).map(link => link.href), ['/explore', '/saved-listings', '/messages', '/wanted']);
        assert.equal(isActiveLink('/requests', links[2]), true);
        assert.equal(isActiveLink('/messages/123', links[2]), true);
        assert.ok(links.every(link => link.icon));
        assert.equal(links[4].isMenu, true);

        const quickLinks = mobileQuickLinks({ isProvider });
        assert.ok(quickLinks.some(link => link.href === '/calendar' && link.label === 'Calendar'));
        assert.ok(!quickLinks.some(link => link.href === '/wanted'));
        assert.deepEqual(quickLinks.filter(link => link.section === 'account').map(link => link.href), isProvider
            ? ['/calendar', '/profile', '/settings', '/app-feedback']
            : ['/calendar', '/profile', '/settings', '/app-feedback', '/become-provider']);
        assert.deepEqual(quickLinks.filter(link => link.section === 'provider').map(link => link.href), isProvider
            ? ['/become-provider', '/dashboard', '/my-listings', '/provider/records']
            : []);
        if (isProvider) {
            assert.equal(quickLinks.some(link => isActiveLink('/my-listings/spaces', link)), true);
            assert.equal(quickLinks.some(link => isActiveLink('/provider-applications/haul', link)), true);
        }
    }
});

test('floating mobile navigation reserves its safe-area space and keeps touch targets', async () => {
    const css = await readFile(new URL('../../resources/css/mobile-navigation.css', import.meta.url), 'utf8');
    const navigation = await readFile(new URL('../../resources/js/Components/Account/MobileBottomNavigation.vue', import.meta.url), 'utf8');
    assert.match(css, /--mobile-navigation-height:calc\(76px \+ env\(safe-area-inset-bottom, 0px\)\)/);
    assert.match(css, /\.marketplace\.has-mobile-navigation \{ padding-bottom:var\(--mobile-navigation-height\)/);
    assert.match(css, /bottom:calc\(12px \+ env\(safe-area-inset-bottom, 0px\)\)/);
    assert.match(css, /\.mobile-bottom-nav-link \{[\s\S]*?min-height:54px/);
    assert.match(css, /\.mobile-quick-handle \{[^}]*min-height:44px[^}]*touch-action:none/);
    assert.match(navigation, /aria-label="Close quick navigation"/);
    assert.match(css, /\.mobile-bottom-nav-link\[aria-current="page"\] \{ background:var\(--ds-bg-subtle\)/);
    assert.match(navigation, /@keydown\.esc\.stop\.prevent="closeQuickMenu"/);
});

test('inbox sections remain available on requests, messages, and message threads', async () => {
    const root = new URL('../../resources/js/', import.meta.url);
    const [navigation, requests, messages, thread] = await Promise.all([
        readFile(new URL('Components/Account/InboxNavigation.vue', root), 'utf8'),
        readFile(new URL('Pages/Account/Requests.vue', root), 'utf8'),
        readFile(new URL('Pages/Account/Messages.vue', root), 'utf8'),
        readFile(new URL('Pages/Account/MessageThread.vue', root), 'utf8'),
    ]);

    assert.match(navigation, /href="\/messages".*active === 'messages'/);
    assert.match(navigation, /href="\/requests".*active === 'requests'/);
    assert.match(requests, /<InboxNavigation active="requests"/);
    assert.match(messages, /<InboxNavigation active="messages"/);
    assert.match(thread, /<InboxNavigation active="messages"/);
});

test('marketplace and account sidebars share their saved collapse state', async () => {
    const root = new URL('../../resources/', import.meta.url);
    const [marketplace, account, shell] = await Promise.all([
        readFile(new URL('js/Layouts/MarketplaceLayout.vue', root), 'utf8'),
        readFile(new URL('js/Layouts/AccountLayout.vue', root), 'utf8'),
        readFile(new URL('css/shell.css', root), 'utf8'),
    ]);
    for (const layout of [marketplace, account]) {
        assert.match(layout, /useSidebarCollapse\('aadi-account-compact'\)/);
        assert.match(layout, /:compact="compact"/);
        assert.match(layout, /:aria-expanded="!compact"/);
    }
    assert.match(shell, /\.has-map-rail\.account-compact \{ --map-rail-width: var\(--ds-sidebar-w-compact\)/);
    assert.match(shell, /\.has-map-rail \{ --map-rail-width: var\(--ds-sidebar-w\)/);
});
