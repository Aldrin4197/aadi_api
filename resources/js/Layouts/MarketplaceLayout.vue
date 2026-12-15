<script setup>
import { computed, ref, watch } from 'vue';
import AccountNavigation from '@/Components/Account/AccountNavigation.vue';
import NotificationBell from '@/Components/Account/NotificationBell.vue';
import EmailVerifyBanner from '@/Components/Account/EmailVerifyBanner.vue';
import MobileBottomNavigation from '@/Components/Account/MobileBottomNavigation.vue';
import SiteFooter from '@/Components/Marketplace/SiteFooter.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useAdminTheme } from '@/composables/useAdminTheme';
import { useSidebarCollapse } from '@/composables/useSidebarCollapse';
import '../../css/marketplace.css';
import '../../css/account.css';
import '../../css/map-explorer.css';
import '../../css/public-ui.css';
import '../../css/shell.css';
const page = usePage();
const { theme, toggle: toggleTheme } = useAdminTheme();
const { compact, animate, toggle: toggleCompact } = useSidebarCollapse('aadi-account-compact');
const signedIn = computed(() => Boolean(page.props.auth?.user));
const isHome = computed(() => !signedIn.value && page.url.split(/[?#]/)[0] === '/');
const isMap = computed(() => page.url.split(/[?#]/)[0] === '/explore');
const drawer = ref(null);
const drawerOpen = ref(false);
function openDrawer() { drawer.value?.showModal(); drawerOpen.value = true; }
function closeDrawer() { drawer.value?.close(); drawerOpen.value = false; }
watch(() => page.url, closeDrawer);
</script>
<template>
  <div class="marketplace" :data-theme="theme" :class="{ 'has-mobile-navigation': signedIn, 'has-map-rail': signedIn, 'account-compact': compact, 'is-animating': animate }">
    <aside v-if="signedIn" class="account-sidebar map-rail" aria-label="User sidebar">
      <AccountNavigation :compact="compact" />
      <button type="button" class="account-collapse" :aria-expanded="!compact" :aria-label="compact ? 'Expand sidebar' : 'Collapse sidebar'" :title="compact ? 'Expand sidebar' : undefined" @click="toggleCompact"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg><span v-if="!compact">Collapse</span></button>
    </aside>
    <a v-if="isHome" href="#explore-map" class="market-skip-link">Skip to the listings map</a>
    <header class="market-header">
      <button v-if="signedIn" type="button" class="market-menu-toggle" aria-label="Open my account navigation" aria-controls="market-account-drawer" :aria-expanded="drawerOpen" @click="openDrawer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg></button>
      <Link :href="signedIn ? '/explore' : '/'" class="brand" :aria-label="signedIn ? 'Aadi map' : 'Aadi home'"><img src="/images/logos/Aadi_Color.png" alt="Aadi" /><span>Good things. Nearby.</span></Link>
      <nav aria-label="Main navigation">
        <a v-if="isHome" href="#explore-map" class="current" aria-current="location">Explore</a><Link v-else href="/explore" :class="{ current: page.url.startsWith('/explore'), 'signed-in-map-link': signedIn, 'nav-icon': signedIn }" :aria-label="signedIn ? 'Map' : undefined" :title="signedIn ? 'Map' : undefined" :aria-current="page.url.startsWith('/explore') ? 'page' : undefined"><svg v-if="signedIn" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 3l6 3 6-3v15l-6 3-6-3-6 3V6zM9 3v15M15 6v15" /></svg><template v-else>Explore</template></Link>
        <Link v-if="signedIn" href="/wanted" class="signed-in-feed-link nav-icon" aria-label="Feed" title="Feed" :class="{ current: page.url.startsWith('/wanted') }" :aria-current="page.url.startsWith('/wanted') ? 'page' : undefined"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11l9-8 9 8M5 9.5V21h14V9.5M9 21v-7h6v7" /></svg></Link>
        <template v-if="!signedIn">
          <a :href="isHome ? '#how-it-works' : '/#how-it-works'" class="landing-nav-link">How it works</a>
          <a :href="isHome ? '#for-providers' : '/#for-providers'" class="landing-nav-link">For providers</a>
          <a :href="isHome ? '#support' : '/#support'" class="landing-nav-link">Support</a>
        </template>
        <button type="button" class="account-theme" aria-label="Dark theme" :aria-pressed="theme === 'dark'" @click="toggleTheme"><svg viewBox="0 0 24 24" aria-hidden="true"><path v-if="theme === 'dark'" d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6l1.4 1.4M17 17l1.4 1.4M5.6 18.4 7 17M17 7l1.4-1.4M12 8a4 4 0 100 8 4 4 0 000-8z" /><path v-else d="M20 14.5A8 8 0 019.5 4 8 8 0 1020 14.5z" /></svg></button>
        <template v-if="signedIn">
          <NotificationBell v-if="page.props.auth?.profileComplete" />
        </template>
        <template v-else><Link href="/login">Log in</Link><Link href="/register" class="button primary">Register</Link></template>
      </nav>
    </header>
    <EmailVerifyBanner />
    <dialog v-if="signedIn" id="market-account-drawer" ref="drawer" class="account-drawer" aria-label="Account navigation" @keydown.esc.prevent.stop="closeDrawer" @close="drawerOpen = false" @click="event => { if (event.target === drawer) closeDrawer(); }">
      <div class="account-drawer-inner"><button class="account-drawer-close" aria-label="Close navigation" autofocus @click="closeDrawer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg></button><AccountNavigation /></div>
    </dialog>
    <div v-if="page.props.flash?.success" class="notice success" role="status">{{ page.props.flash.success }}</div>
    <slot />
    <SiteFooter v-if="!isMap" />
    <MobileBottomNavigation v-if="signedIn" />
  </div>
</template>
