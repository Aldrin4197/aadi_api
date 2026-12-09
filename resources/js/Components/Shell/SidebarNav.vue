<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { isActiveLink } from '../Account/accountLinks.mjs';
import SidebarUser from './SidebarUser.vue';

/**
 * Shared sidebar body for the admin and account shells: quick search ("/"), collapsible groups with
 * badges, and a pinned settings menu. Items are `{ label, href, icon, badge?, activePaths? }`.
 */
const props = defineProps({
    groups: { type: Array, required: true },
    settings: { type: Array, default: () => [] },
    compact: Boolean,
    label: { type: String, default: 'Sidebar' },
    storageKey: { type: String, required: true },
});

const page = usePage();
const root = ref(null);
const path = computed(() => page.url.split(/[?#]/)[0]);
const isActive = item => isActiveLink(path.value, item);
const badgeText = count => (count > 99 ? '99+' : String(count));
const total = items => items.reduce((sum, item) => sum + (item.badge || 0), 0);

// The layout remounts on every Inertia visit, so saved state is read synchronously.
const collapsedKey = `${props.storageKey}-groups`;
let saved = [];
try { saved = JSON.parse(localStorage.getItem(collapsedKey) || '[]'); } catch { /* storage unavailable */ }
const collapsed = reactive(Object.fromEntries(saved.map(key => [key, true])));
function toggleGroup(key) {
    collapsed[key] = !collapsed[key];
    try { localStorage.setItem(collapsedKey, JSON.stringify(Object.keys(collapsed).filter(name => collapsed[name]))); } catch { /* storage unavailable */ }
}
const isOpen = group => !collapsed[group.key] || group.items.some(isActive);

const allItems = computed(() => [
    ...props.groups.flatMap(group => group.items.map(item => ({ ...item, group: group.label }))),
    ...props.settings.map(item => ({ ...item, group: 'Settings' })),
]);

// Quick search
const dialog = ref(null);
const field = ref(null);
const query = ref('');
const cursor = ref(0);
const results = computed(() => {
    const term = query.value.trim().toLowerCase();
    if (!term) return allItems.value;
    return allItems.value
        .filter(item => item.label.toLowerCase().includes(term) || item.group.toLowerCase().includes(term))
        .sort((a, b) => Number(b.label.toLowerCase().startsWith(term)) - Number(a.label.toLowerCase().startsWith(term)));
});
watch(query, () => { cursor.value = 0; });
function openSearch() {
    if (dialog.value?.open) return;
    query.value = '';
    cursor.value = 0;
    dialog.value?.showModal();
    nextTick(() => field.value?.focus());
}
function closeSearch() { dialog.value?.close(); }
function go(item) {
    if (!item) return;
    closeSearch();
    router.visit(item.href);
}
function onSearchKey(event) {
    if (event.key === 'ArrowDown') { event.preventDefault(); cursor.value = Math.min(cursor.value + 1, results.value.length - 1); }
    else if (event.key === 'ArrowUp') { event.preventDefault(); cursor.value = Math.max(cursor.value - 1, 0); }
    else if (event.key === 'Enter') { event.preventDefault(); go(results.value[cursor.value]); }
    nextTick(() => dialog.value?.querySelector('[aria-selected="true"]')?.scrollIntoView({ block: 'nearest' }));
}
function onShortcut(event) {
    if (event.key !== '/' || event.defaultPrevented || event.metaKey || event.ctrlKey || event.altKey) return;
    const target = event.target;
    if (target instanceof HTMLElement && (target.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName))) return;
    const el = root.value;
    if (!el || !el.getClientRects().length) return;
    // With a drawer open, only the drawer's own sidebar answers.
    const openDrawer = document.querySelector('dialog.account-drawer[open], dialog.admin-drawer[open]');
    if (openDrawer && !openDrawer.contains(el)) return;
    event.preventDefault();
    openSearch();
}

// Settings menu: fixed-position so the sidebar's own scroll area cannot clip it.
const menuOpen = ref(false);
const menuButton = ref(null);
const menu = ref(null);
const menuStyle = ref({});
function placeMenu() {
    const rect = menuButton.value.getBoundingClientRect();
    menuStyle.value = props.compact
        ? { left: `${rect.right + 8}px`, bottom: `${window.innerHeight - rect.bottom}px`, minWidth: '208px' }
        : { left: `${rect.left}px`, bottom: `${window.innerHeight - rect.top + 6}px`, width: `${rect.width}px` };
}
function toggleMenu() {
    if (menuOpen.value) { menuOpen.value = false; return; }
    placeMenu();
    menuOpen.value = true;
    nextTick(() => menu.value?.querySelector('a')?.focus());
}
function closeMenu(restore = false) {
    menuOpen.value = false;
    if (restore === true) menuButton.value?.focus();
}
function onDocumentPointer(event) {
    if (menuOpen.value && !menu.value?.contains(event.target) && !menuButton.value?.contains(event.target)) menuOpen.value = false;
}
function onMenuKey(event) {
    if (event.key === 'Escape') { event.preventDefault(); closeMenu(true); return; }
    if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
    event.preventDefault();
    const items = [...menu.value.querySelectorAll('a')];
    const index = items.indexOf(document.activeElement);
    items[(index + (event.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length]?.focus();
}
watch(path, () => { menuOpen.value = false; });

onMounted(() => {
    document.addEventListener('keydown', onShortcut);
    document.addEventListener('pointerdown', onDocumentPointer);
    window.addEventListener('resize', closeMenu);
});
onBeforeUnmount(() => {
    document.removeEventListener('keydown', onShortcut);
    document.removeEventListener('pointerdown', onDocumentPointer);
    window.removeEventListener('resize', closeMenu);
});

const icons = {
    search: 'M11 4a7 7 0 100 14 7 7 0 000-14zM20 20l-4-4',
    gear: 'M12 15a3 3 0 100-6 3 3 0 000 6zM19.4 15a1.7 1.7 0 00.3 1.8l.1.1a2 2 0 01-2.8 2.8l-.1-.1a1.7 1.7 0 00-1.8-.3 1.7 1.7 0 00-1 1.5V21a2 2 0 01-4 0v-.1a1.7 1.7 0 00-1.1-1.5 1.7 1.7 0 00-1.8.3l-.1.1a2 2 0 01-2.8-2.8l.1-.1a1.7 1.7 0 00.3-1.8 1.7 1.7 0 00-1.5-1H3a2 2 0 010-4h.1a1.7 1.7 0 001.5-1.1 1.7 1.7 0 00-.3-1.8l-.1-.1a2 2 0 012.8-2.8l.1.1a1.7 1.7 0 001.8.3H9a1.7 1.7 0 001-1.5V3a2 2 0 014 0v.1a1.7 1.7 0 001 1.5 1.7 1.7 0 001.8-.3l.1-.1a2 2 0 012.8 2.8l-.1.1a1.7 1.7 0 00-.3 1.8V9a1.7 1.7 0 001.5 1H21a2 2 0 010 4h-.1a1.7 1.7 0 00-1.5 1z',
    chevron: 'm6 9 6 6 6-6',
};
</script>

<template>
    <div ref="root" class="snav" :class="{ 'is-compact': compact }">
        <button type="button" class="snav-search" :title="compact ? 'Search (/)' : undefined" aria-label="Search navigation" aria-keyshortcuts="/" @click="openSearch">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="icons.search" /></svg>
            <template v-if="!compact"><span>Search</span><kbd>/</kbd></template>
        </button>

        <nav class="snav-nav" :aria-label="label">
            <section v-for="group in groups" :key="group.key" class="snav-group">
                <h2 v-if="!compact" class="snav-heading">
                    <button type="button" :aria-expanded="isOpen(group)" @click="toggleGroup(group.key)">
                        <span>{{ group.label }}</span>
                        <b v-if="!isOpen(group) && total(group.items)" class="snav-badge is-inline">{{ badgeText(total(group.items)) }}</b>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="icons.chevron" /></svg>
                    </button>
                </h2>
                <div v-show="compact || isOpen(group)" class="snav-items">
                    <Link v-for="item in group.items" :key="item.href" :href="item.href" class="snav-link" :aria-label="item.badge ? `${item.label}, ${item.badge} waiting` : item.label" :title="compact ? item.label : undefined" :aria-current="isActive(item) ? 'page' : undefined">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="item.icon" /></svg>
                        <span v-if="!compact" class="snav-text">{{ item.label }}</span>
                        <b v-if="item.badge" class="snav-badge" :class="{ 'is-dot': compact }" aria-hidden="true">{{ badgeText(item.badge) }}</b>
                    </Link>
                </div>
            </section>
        </nav>

        <div v-if="settings.length" class="snav-footer">
            <button ref="menuButton" type="button" class="snav-link snav-settings" aria-haspopup="menu" :aria-expanded="menuOpen" :title="compact ? 'Settings' : undefined" aria-label="Settings menu" @click="toggleMenu">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="icons.gear" /></svg>
                <template v-if="!compact"><span class="snav-text">Settings</span><svg class="snav-caret" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 15 6-6 6 6" /></svg></template>
                <b v-if="total(settings)" class="snav-badge" :class="{ 'is-dot': compact }" aria-hidden="true">{{ badgeText(total(settings)) }}</b>
            </button>
            <div v-if="menuOpen" ref="menu" class="snav-menu" role="menu" aria-label="Settings" :style="menuStyle" @keydown="onMenuKey">
                <Link v-for="item in settings" :key="item.href" :href="item.href" class="snav-menu-item" role="menuitem" :aria-current="isActive(item) ? 'page' : undefined">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="item.icon" /></svg>
                    <span>{{ item.label }}</span>
                    <b v-if="item.badge" class="snav-badge">{{ badgeText(item.badge) }}</b>
                </Link>
            </div>
        </div>

        <SidebarUser :compact="compact" />

        <dialog ref="dialog" class="snav-palette" aria-label="Search navigation" @click="event => { if (event.target === dialog) closeSearch(); }">
            <div class="snav-palette-box">
                <div class="snav-palette-field">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="icons.search" /></svg>
                    <input ref="field" v-model="query" type="text" role="combobox" aria-expanded="true" aria-controls="snav-results" placeholder="Go to…" autocomplete="off" spellcheck="false" @keydown="onSearchKey" />
                    <kbd>Esc</kbd>
                </div>
                <ul id="snav-results" class="snav-results" role="listbox">
                    <li v-for="(item, index) in results" :key="item.href" role="option" :aria-selected="index === cursor" :class="{ 'is-active': index === cursor }" @mousemove="cursor = index" @click="go(item)">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="item.icon" /></svg>
                        <span>{{ item.label }}</span>
                        <small>{{ item.group }}</small>
                        <b v-if="item.badge" class="snav-badge">{{ badgeText(item.badge) }}</b>
                    </li>
                    <li v-if="!results.length" class="snav-empty">Nothing matches “{{ query }}”.</li>
                </ul>
            </div>
        </dialog>
    </div>
</template>
