<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { accountLinks } from './accountLinks.mjs';
import SidebarNav from '../Shell/SidebarNav.vue';

defineProps({ compact: Boolean });
const page = usePage();
const user = computed(() => page.props.auth?.user);
const badges = computed(() => page.props.navBadges || {});
const links = computed(() => accountLinks({ isProvider: page.props.auth?.isProvider }));

// Within a group, items run from most to least used.
const order = ['/explore', '/wanted', '/messages', '/saved-listings', '/calendar', '/dashboard', '/my-listings', '/provider/records', '/profile', '/settings', '/become-provider', '/app-feedback'];
const withBadge = link => ({ ...link, badge: link.href === '/messages' ? badges.value.inbox || 0 : 0 });
const inGroup = key => links.value.filter(link => link.group === key).sort((a, b) => order.indexOf(a.href) - order.indexOf(b.href)).map(withBadge);

const groups = computed(() => {
    const list = [
        { key: 'browse', label: 'Browse', items: inGroup('browse') },
        { key: 'activity', label: 'My activity', items: inGroup('activity') },
    ];
    // Providers work from their workspace first.
    if (page.props.auth?.isProvider) list.unshift({ key: 'workspace', label: 'Provider workspace', items: inGroup('workspace') });
    return list.filter(group => group.items.length);
});

const settingsLabels = { '/settings': 'Account settings' };
const settings = computed(() => {
    const items = inGroup('settings').map(link => ({ ...link, label: settingsLabels[link.href] || link.label }));
    if (user.value?.is_admin) items.push({ label: 'Admin dashboard', href: '/admin/dashboard', icon: 'm5 12 4 4L19 6M12 3l9 4v6c0 4-9 8-9 8S3 17 3 13V7z', badge: 0 });
    return items;
});
</script>

<template>
    <Link href="/explore" class="account-brand" aria-label="Aadi map"><img src="/images/logos/Aadi_icon.png" alt="" /><span v-if="!compact">Aadi</span></Link>
    <SidebarNav :groups="groups" :settings="settings" :compact="compact" label="User workspace" storage-key="aadi-account-nav" />
</template>
