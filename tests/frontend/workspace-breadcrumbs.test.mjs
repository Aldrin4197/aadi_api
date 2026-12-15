import { test } from 'node:test';
import assert from 'node:assert/strict';
import { workspaceBreadcrumbs } from '../../resources/js/Components/Shell/breadcrumbs.mjs';

test('admin breadcrumbs use real parents and ignore query strings', () => {
    assert.deepEqual(workspaceBreadcrumbs('/admin/dashboard?range=7', 'admin'), [{ label: 'Dashboard' }]);
    assert.deepEqual(workspaceBreadcrumbs('/admin/users/42/listings', 'admin'), [
        { label: 'Dashboard', href: '/admin/dashboard' },
        { label: 'Users', href: '/admin/users' },
        { label: 'User listings' },
    ]);
    assert.deepEqual(workspaceBreadcrumbs('/admin/unknown', 'admin'), []);
});

test('account breadcrumbs respect provider access and nested destinations', () => {
    assert.deepEqual(workspaceBreadcrumbs('/my-listings', 'account', false), [{ label: 'My listings' }]);
    assert.deepEqual(workspaceBreadcrumbs('/my-listings?service=spaces', 'account', true), [
        { label: 'Dashboard', href: '/dashboard' }, { label: 'My listings' },
    ]);
    assert.deepEqual(workspaceBreadcrumbs('/messages/12', 'account'), [
        { label: 'Inbox', href: '/messages' }, { label: 'Conversation' },
    ]);
    assert.deepEqual(workspaceBreadcrumbs('/provider-applications/haul', 'account', false), [
        { label: 'Become a provider', href: '/become-provider' }, { label: 'Application' },
    ]);
});
