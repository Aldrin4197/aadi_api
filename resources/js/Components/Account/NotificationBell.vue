<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import NotificationIcon from './NotificationIcon.vue';
import { notificationPresentation } from './notificationPresentation.mjs';

const page = usePage();
const unread = ref(page.props.notifications?.unread ?? 0);
const open = ref(false);
const loading = ref(false);
const failed = ref(false);
const items = ref([]);
const root = ref(null);
const button = ref(null);
let timer;

watch(() => page.props.notifications?.unread, value => { if (typeof value === 'number') unread.value = value; });

const badge = computed(() => (unread.value > 9 ? '9+' : String(unread.value)));
const label = computed(() => (unread.value ? `Notifications, ${unread.value} unread` : 'Notifications'));

function ago(iso) {
    const minutes = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 60000));
    if (minutes < 1) return 'Just now';
    if (minutes < 60) return `${minutes}m ago`;
    if (minutes < 1440) return `${Math.round(minutes / 60)}h ago`;
    if (minutes < 10080) return `${Math.round(minutes / 1440)}d ago`;
    return new Date(iso).toLocaleDateString('en-PH', { month: 'short', day: 'numeric' });
}

async function refreshCount() {
    if (document.hidden) return;
    try { unread.value = (await axios.get('/notifications/count')).data.unread; } catch { /* the badge simply stays as it is */ }
}
async function load() {
    loading.value = true;
    failed.value = false;
    try {
        const { data } = await axios.get('/notifications');
        items.value = data.items;
        unread.value = data.unread;
    } catch {
        failed.value = true;
    } finally {
        loading.value = false;
    }
}
async function toggle() {
    open.value = !open.value;
    if (open.value) await load();
}
function close(refocus = false) {
    open.value = false;
    if (refocus) button.value?.focus();
}
async function choose(item) {
    if (!item.read) {
        item.read = true;
        try { unread.value = (await axios.post(`/notifications/${item.id}/read`)).data.unread; } catch { item.read = false; }
    }
    if (item.href) {
        close();
        router.visit(item.href);
    }
}
async function readAll() {
    try {
        unread.value = (await axios.post('/notifications/read-all')).data.unread;
        items.value.forEach(item => { item.read = true; });
    } catch { /* leave the list unchanged so the user can retry */ }
}

function outside(event) { if (open.value && !root.value?.contains(event.target)) close(); }
function keydown(event) { if (event.key === 'Escape' && open.value) { event.stopPropagation(); close(true); } }
function refreshNotifications() { if (open.value) load(); else refreshCount(); }
function visible() { if (!document.hidden) refreshNotifications(); }
function onRealtime() { if (!document.hidden) refreshNotifications(); }

onMounted(() => {
    document.addEventListener('pointerdown', outside);
    document.addEventListener('visibilitychange', visible);
    window.addEventListener('aadi:realtime', onRealtime);
    timer = setInterval(refreshNotifications, 60000);
});
onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', outside);
    document.removeEventListener('visibilitychange', visible);
    window.removeEventListener('aadi:realtime', onRealtime);
    clearInterval(timer);
});
watch(() => page.url, () => { if (open.value) close(); });
</script>

<template>
    <div ref="root" class="bell" @keydown="keydown">
        <button ref="button" type="button" class="bell-button" :aria-label="label" aria-haspopup="true" :aria-expanded="open" aria-controls="notification-panel" @click="toggle">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 8a6 6 0 1112 0c0 7 3 8 3 8H3s3-1 3-8M10.3 20a1.9 1.9 0 003.4 0" /></svg>
            <span v-if="unread" class="bell-badge" aria-hidden="true">{{ badge }}</span>
        </button>

        <section v-if="open" id="notification-panel" class="bell-panel" aria-label="Notifications">
            <header>
                <h2>Notifications</h2>
                <button v-if="unread" type="button" class="link" @click="readAll">Mark all as read</button>
            </header>

            <p v-if="loading && !items.length" class="state" role="status">Loading…</p>
            <p v-else-if="failed" class="state" role="alert">Could not load notifications. <button type="button" class="link" @click="load">Try again</button></p>
            <p v-else-if="!items.length" class="state empty">You're all caught up.<small>We'll let you know here when something needs your attention.</small></p>

            <ul v-else>
                <li v-for="item in items" :key="item.id">
                    <button type="button" class="item" :class="[`tone-${item.tone}`, { unread: !item.read, plain: !item.href }]" @click="choose(item)">
                        <NotificationIcon :icon="notificationPresentation(item).icon" />
                        <span class="body">
                            <span class="brand">{{ notificationPresentation(item).label }}</span>
                            <strong>{{ item.title }}</strong>
                            <span v-if="item.text" class="text">{{ item.text }}</span>
                            <time :datetime="item.createdAt">{{ ago(item.createdAt) }}</time>
                        </span>
                        <span v-if="!item.read" class="dot"><span class="sr-only">Unread</span></span>
                    </button>
                </li>
            </ul>
        </section>
    </div>
</template>

<style scoped>
.bell { position:relative; flex-shrink:0; }
.bell-button { position:relative; display:grid; place-items:center; width:44px; height:44px; border-radius:50%; color:var(--ds-text, #183e3b); cursor:pointer; }
.bell-button:hover, .bell-button[aria-expanded=true] { background:var(--ds-bg-subtle, #e3f6f4); }
.bell-button:focus-visible { outline:2px solid var(--ds-accent,#137671); outline-offset:2px; }
.bell-button svg { width:var(--aadi-icon-size); height:var(--aadi-icon-size); fill:none; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }
.bell-badge { position:absolute; top:1px; right:0; min-width:19px; height:19px; padding:0 4px; box-sizing:border-box; border-radius:10px; background:#e0522d; color:#fff; font-size:var(--aadi-type-caption); font-weight:700; line-height:15px; text-align:center; border:2px solid var(--ds-bg-surface, #fff); }

.bell-panel { position:absolute; right:-6px; top:calc(100% + 10px); z-index:1300; width:min(380px, calc(100vw - 24px)); max-height:min(520px, calc(100dvh - 100px)); display:flex; flex-direction:column; border:1px solid var(--ds-border,#e8ebe3); border-radius:var(--ds-radius-xl,18px); background:var(--ds-bg-surface,#fffaf0); box-shadow:0 16px 44px #0000003d; color:var(--ds-text,#183e3b); text-align:left; font-family:Quicksand, system-ui, sans-serif; overflow:hidden; }
.bell-panel header { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:14px 16px; border-bottom:1px solid var(--ds-border,#e7efec); }
.bell-panel h2 { margin:0; font-size:var(--aadi-type-body); font-weight:700; }
.link { min-height:32px; font-size:var(--aadi-type-caption); font-weight:700; color:var(--ds-accent,#137671); text-decoration:underline; cursor:pointer; }
.link:focus-visible { outline:2px solid var(--ds-accent,#137671); outline-offset:2px; border-radius:4px; }
.state { margin:0; padding:32px 20px; text-align:center; font-size:var(--aadi-type-body); color:var(--ds-text-muted,#586e6c); }
.state.empty { color:var(--ds-text,#183e3b); font-weight:700; }
.state small { display:block; margin-top:6px; font-weight:500; color:var(--ds-text-muted,#7b918d); font-size:var(--aadi-type-caption); line-height:1.5; }
ul { list-style:none; margin:0; padding:8px; overflow-y:auto; overscroll-behavior:contain; }
li + li { margin-top:4px; }
.item { display:flex; align-items:flex-start; gap:12px; width:100%; padding:12px; border-radius:12px; text-align:left; cursor:pointer; background:transparent; }
.item.plain { cursor:default; }
.item:hover { background:var(--ds-bg-subtle,#f1f3ea); }
.item.unread { background:var(--ds-nav-active-bg,#edf3e9); }
.item.unread:hover { background:var(--ds-nav-active-bg,#e5eee2); }
.item:focus-visible { outline:2px solid var(--ds-accent,#137671); outline-offset:-2px; }
.body { display:flex; flex-direction:column; gap:3px; min-width:0; flex:1; padding-left:12px; border-left:1px solid var(--ds-border,#d5ded4); }
.brand { color:var(--ds-accent,#17645e); font-size:var(--aadi-type-caption); font-weight:700; }
.body strong { font-size:var(--aadi-type-body); line-height:1.4; }
.unread .body strong { font-weight:700; }
.item:not(.unread) .body strong { font-weight:600; color:var(--ds-text-muted,#42665e); }
.text { font-size:var(--aadi-type-caption); line-height:1.5; color:var(--ds-text-muted,#586e6c); overflow-wrap:anywhere; }
.body time { font-size:var(--aadi-type-caption); color:var(--ds-text-muted,#8aa09c); }
.dot { width:9px; height:9px; margin-top:6px; border-radius:50%; background:var(--ds-accent,#1fa6a0); flex-shrink:0; }
@media (max-width:520px) { .bell { position:static; } .bell-panel { position:fixed; left:12px; right:12px; top:72px; width:auto; } }
</style>
