<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AccountNavigation from '@/Components/Account/AccountNavigation.vue';
import NotificationBell from '@/Components/Account/NotificationBell.vue';
import EmailVerifyBanner from '@/Components/Account/EmailVerifyBanner.vue';
import MobileBottomNavigation from '@/Components/Account/MobileBottomNavigation.vue';
import WorkspaceBreadcrumbs from '@/Components/Shell/WorkspaceBreadcrumbs.vue';
import HeaderSearch from '@/Components/Shell/HeaderSearch.vue';
import { useSidebarCollapse } from '@/composables/useSidebarCollapse';
import { useAdminTheme } from '@/composables/useAdminTheme';
import '../../css/marketplace.css';
import '../../css/account.css';
import '../../css/account-ui.css';
import '../../css/shell.css';
const props = defineProps({ themeable: { type: Boolean, default: true } });
const { theme, toggle: toggleTheme } = useAdminTheme();
const page = usePage();
const { compact, animate, toggle: toggleCompact } = useSidebarCollapse('aadi-account-compact');
const drawer = ref(null);
const drawerOpen = ref(false);
const title = computed(() => page.url.startsWith('/saved-listings') ? 'Saved listings' : page.url.startsWith('/requests') || page.url.startsWith('/messages') ? 'Inbox' : page.url.startsWith('/calendar') ? 'Calendar' : page.url.startsWith('/dashboard') ? 'Dashboard' : page.url.startsWith('/provider/records') ? 'Rentals and jobs' : page.url.startsWith('/profile') ? 'Profile' : page.url.startsWith('/settings') ? 'Settings' : page.url.startsWith('/app-feedback') ? 'App feedback' : page.url.startsWith('/my-listings') ? 'My listings' : page.url.startsWith('/admin/approvals') ? 'Review applications' : 'Provider roles');
function closeDrawer() { drawer.value?.close(); drawerOpen.value = false; }
function openDrawer() { drawer.value?.showModal(); drawerOpen.value = true; }
let desktop;
let previousOverflow;
watch(drawerOpen, open => {
  if (open) { previousOverflow = document.body.style.overflow; document.body.style.overflow = 'hidden'; }
  else if (previousOverflow !== undefined) { document.body.style.overflow = previousOverflow; previousOverflow = undefined; }
});
function resize() { if (desktop?.matches) closeDrawer(); }
onMounted(() => { desktop = window.matchMedia('(min-width: 1024px)'); desktop.addEventListener('change', resize); });
onBeforeUnmount(() => {
  desktop?.removeEventListener('change', resize);
  if (previousOverflow !== undefined) document.body.style.overflow = previousOverflow;
});
watch(() => page.url, closeDrawer);
</script>
<template>
  <div class="marketplace account-layout" :data-theme="props.themeable ? theme : 'light'" :class="{ 'account-compact': compact, 'is-animating': animate, 'has-mobile-navigation': page.props.auth?.user }">
    <a class="account-skip" href="#account-content">Skip to content</a>
    <aside class="account-sidebar"><AccountNavigation :compact="compact" /><button type="button" class="account-collapse" :aria-expanded="!compact" :aria-label="compact ? 'Expand sidebar' : 'Collapse sidebar'" :title="compact ? 'Expand sidebar' : undefined" @click="toggleCompact"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg><span v-if="!compact">Collapse</span></button></aside>
    <dialog id="account-drawer" ref="drawer" class="account-drawer" aria-label="Account navigation" @keydown.esc.prevent.stop="closeDrawer" @close="drawerOpen = false" @click="event => { if (event.target === drawer) closeDrawer(); }">
      <div class="account-drawer-inner"><button class="account-drawer-close" aria-label="Close navigation" autofocus @click="closeDrawer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg></button><AccountNavigation /></div>
    </dialog>
    <div class="account-body">
      <header class="account-header">
        <button class="account-mobile-toggle" aria-label="Open account navigation" aria-controls="account-drawer" :aria-expanded="drawerOpen" @click="openDrawer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg></button>
        <div class="account-header-title"><WorkspaceBreadcrumbs workspace="account" /><strong>{{ title }}</strong></div>
        <HeaderSearch />
        <button v-if="props.themeable" type="button" class="account-theme" aria-label="Dark theme" :aria-pressed="theme === 'dark'" @click="toggleTheme"><svg viewBox="0 0 24 24" aria-hidden="true"><path v-if="theme === 'dark'" d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6l1.4 1.4M17 17l1.4 1.4M5.6 18.4 7 17M17 7l1.4-1.4M12 8a4 4 0 100 8 4 4 0 000-8z" /><path v-else d="M20 14.5A8 8 0 019.5 4 8 8 0 1020 14.5z" /></svg></button>
        <NotificationBell v-if="page.props.auth?.profileComplete" />
      </header>
      <div id="account-content" tabindex="-1" class="account-content">
        <EmailVerifyBanner />
        <div v-if="page.props.flash?.success" class="notice success" role="status">{{ page.props.flash.success }}</div>
        <slot />
      </div>
      <MobileBottomNavigation v-if="page.props.auth?.user" />
    </div>
  </div>
</template>
