<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import '../../../css/mobile-navigation.css';

defineProps({ menuOpen: Boolean });
defineEmits(['more']);

const page = usePage();
const path = computed(() => page.url.split(/[?#]/)[0]);
const badges = computed(() => page.props.navBadges || {});
const links = computed(() => [
    { label: 'Dashboard', href: '/admin/dashboard', match: ['/admin/dashboard', '/admin/analytics'], icon: 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z' },
    { label: 'Users', href: '/admin/users', match: ['/admin/users', '/admin/approvals', '/admin/reports'], badge: (badges.value.approvals || 0) + (badges.value.reports || 0), icon: 'M16 7a4 4 0 11-8 0 4 4 0 018 0M4 21v-2a8 8 0 0116 0v2' },
    { label: 'Listings', href: '/admin/listings', match: ['/admin/listings', '/admin/vehicles', '/admin/services', '/admin/wanted'], icon: 'm3 11 9-8 9 8M5 9v12h14V9M9 21v-8h6v8' },
    { label: 'Support', href: '/admin/tickets', match: ['/admin/tickets'], badge: badges.value.tickets || 0, icon: 'M3 4h18v13H8l-5 4z' },
]);
const active = link => link.match.some(prefix => path.value === prefix || path.value.startsWith(`${prefix}/`));
const moreActive = computed(() => !links.value.some(active));
</script>

<template>
    <nav class="mobile-bottom-nav admin-bottom-nav" aria-label="Admin quick navigation">
        <Link v-for="link in links" :key="link.href" :href="link.href" class="mobile-bottom-nav-link" :aria-current="active(link) ? 'page' : undefined">
            <span class="mobile-bottom-nav-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="link.icon" /></svg>
                <b v-if="link.badge" class="mobile-bottom-nav-badge"><span class="sr-only">{{ link.badge }} pending</span><span aria-hidden="true">{{ link.badge > 9 ? '9+' : link.badge }}</span></b>
            </span>
            <span>{{ link.label }}</span>
        </Link>
        <button type="button" class="mobile-bottom-nav-link" aria-controls="admin-drawer" aria-haspopup="dialog" :aria-expanded="menuOpen" :aria-current="moreActive ? 'page' : undefined" @click="$emit('more')">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg>
            <span>More</span>
        </button>
    </nav>
</template>
