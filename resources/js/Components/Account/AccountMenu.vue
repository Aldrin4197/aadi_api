<script setup>
import { computed, onMounted, onBeforeUnmount, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import UserAvatar from './UserAvatar.vue';
import { accountLinks } from './accountLinks.mjs';
const page = usePage();
const user = computed(() => page.props.auth?.user);
const links = computed(() => accountLinks({ isProvider: page.props.auth?.isProvider })
  .filter(link => ['/profile', '/settings'].includes(link.href)));
const details = ref(null);
function close() { if (details.value) details.value.open = false; }
function outside(event) { if (!details.value?.contains(event.target)) close(); }
function escape(event) {
  if (event.key === 'Escape' && details.value?.open) {
    close(); details.value.querySelector('summary')?.focus();
    event.stopPropagation();
  }
}
watch(() => page.url, close);
onMounted(() => document.addEventListener('pointerdown', outside));
onBeforeUnmount(() => document.removeEventListener('pointerdown', outside));
</script>
<template>
  <details v-if="user" ref="details" class="account-menu" @keydown="escape" @focusout="event => { if (!event.currentTarget.contains(event.relatedTarget)) close(); }">
    <summary :aria-label="`Account menu for ${user.name}${user.emailVerified === false ? ', email not verified' : ''}`" :class="{ unverified: user.emailVerified === false }"><UserAvatar :user="user" /></summary>
    <div class="account-menu-panel">
      <Link :href="`/providers/${user.id}`" class="account-menu-identity" @click="close"><strong>{{ user.name }}</strong><span>{{ user.email }}</span><em v-if="user.emailVerified === false" class="account-menu-unverified">Email not verified</em><small>View public profile</small></Link>
      <nav aria-label="Account navigation" @click="close">
        <Link v-for="link in links" :key="link.href" :href="link.href">{{ link.label }}</Link>
        <Link href="/logout" method="post" as="button">Log out</Link>
      </nav>
    </div>
  </details>
</template>
<style scoped>
.account-menu { position: relative; }
.account-menu summary { position: relative; list-style: none; display: grid; place-items: center; cursor: pointer; width: 44px; height: 44px; border-radius: 50%; }
.account-menu summary:focus-visible { outline: 2px solid #137671; outline-offset: 2px; }
.account-menu summary::-webkit-details-marker { display: none; }
.account-menu-panel { position: absolute; right: 0; top: calc(100% + 12px); width: min(280px, calc(100vw - 32px)); z-index: 1200; border: 1px solid var(--line); border-radius: 12px; background: var(--ds-bg-surface,#fff); box-shadow: 0 12px 36px #00000033; padding: 8px; color: var(--ink); }
.account-menu-identity { display: flex; flex-direction: column; gap: 4px; padding: 12px; border-bottom: 1px solid var(--line); overflow-wrap: anywhere; }
.account-menu-panel a.account-menu-identity { display: flex; width: auto; min-height: 0; border-radius: 6px 6px 0 0; }
.account-menu-identity small { font-size: var(--aadi-type-caption); font-weight: 700; color: var(--teal); }
.account-menu-identity strong { font-size: var(--aadi-type-body); }
.account-menu-identity span { font-size: var(--aadi-type-caption); color: var(--muted); font-weight: 400; }
.account-menu-unverified { align-self: flex-start; font-style: normal; font-size: var(--aadi-type-caption); font-weight: 700; color: var(--ds-warn-text,#6b4a0a); background: var(--ds-warn-bg,#fff5df); border: 1px solid var(--ds-warn-border,#f0d9a4); border-radius: 999px; padding: 2px 8px; }
.account-menu summary.unverified::after { content: ''; position: absolute; top: 4px; right: 4px; width: 10px; height: 10px; border-radius: 50%; background: #e3a44b; border: 2px solid var(--ds-bg-surface,#fff); }
.account-menu-panel nav { display: flex; flex-direction: column; align-items: stretch; gap: 2px; padding-top: 6px; }
.account-menu-panel a, .account-menu-panel button { display: block; padding: 12px; border-radius: 6px; font-size: var(--aadi-type-body); text-align: left; min-height: 44px; width: 100%; }
.account-menu-panel a:hover, .account-menu-panel button:hover { background: var(--ds-bg-subtle,#eff5f1); }
</style>
