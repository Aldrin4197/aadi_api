<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import SidebarNav from '../Shell/SidebarNav.vue';

defineProps({ compact: Boolean });
const badges = computed(() => usePage().props.navBadges || {});
const item = (label, href, icon, badge = 0) => ({ label, href, icon, badge });

// Ordered by how often an admin reaches for each area: oversight, people, content, then support.
const groups = computed(() => [
    { key: 'overview', label: 'Overview', items: [
        item('Dashboard', '/admin/dashboard', 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z'),
        item('Analytics', '/admin/analytics', 'M4 21V11h4v10M10 21V6h4v15M16 21V3h4v18'),
    ] },
    { key: 'people', label: 'People', items: [
        item('Role approvals', '/admin/approvals', 'm5 12 4 4L19 6M12 3l9 4v6c0 4-9 8-9 8S3 17 3 13V7z', badges.value.approvals),
        item('Account reports', '/admin/reports', 'M12 3 2 21h20L12 3zM12 9v5M12 17v1', badges.value.reports),
        item('Users', '/admin/users', 'M16 7a4 4 0 11-8 0 4 4 0 018 0M4 21v-2a8 8 0 0116 0v2'),
    ] },
    { key: 'marketplace', label: 'Marketplace', items: [
        item('Properties', '/admin/listings', 'm3 11 9-8 9 8M5 9v12h14V9M9 21v-8h6v8'),
        item('Vehicles', '/admin/vehicles', 'M3 5h12v12H3zM15 9h4l3 4v4h-7M5 17v3h3v-3M17 17v3h3v-3'),
        item('Rakets & services', '/admin/services', 'M3 7h18v14H3zM8 7V3h8v4M3 12l9 4 9-4'),
        item('Feed posts', '/admin/wanted', 'M4 4h16v12H9l-5 4zM8 9h8M8 12h5', badges.value.feedReports),
    ] },
    { key: 'support', label: 'Support', items: [
        item('Support tickets', '/admin/tickets', 'M3 4h18v13H8l-5 4z', badges.value.tickets),
    ] },
]);

const settings = [
    item('Aadi Plus', '/admin/aadiplus', 'M12 3l8 9-8 9-8-9zM12 9v6M9 12h6'),
    item('Page management', '/admin/pages', 'M5 3h10l4 4v14H5zM15 3v5h4M8 12h8M8 16h8'),
    item('App feedback', '/admin/app-feedback', 'm12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-2.9-5.6 2.9 1.1-6.2L3 9.6l6.2-.9z'),
    item('Open marketplace', '/explore', 'M14 3h7v7M21 3l-11 11M10 3H3v18h18v-7'),
];
</script>

<template>
    <div class="admin-navigation" :class="{ 'is-compact': compact }">
        <Link href="/admin/dashboard" class="admin-brand" aria-label="Aadi administration"><img src="/images/logos/Aadi_icon.png" alt="" /><span v-if="!compact">Aadi<small>Admin</small></span></Link>
        <SidebarNav :groups="groups" :settings="settings" :compact="compact" label="Admin navigation" storage-key="aadi-admin-nav" />
    </div>
</template>
