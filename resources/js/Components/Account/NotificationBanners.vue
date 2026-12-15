<script setup>
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import NotificationIcon from './NotificationIcon.vue';
import { createNotificationTracker, notificationPresentation } from './notificationPresentation.mjs';

const page = usePage();
const queue = ref([]);
const error = ref('');
const busy = ref(false);
const target = ref('body');
const current = computed(() => queue.value[0]);
let tracker = createNotificationTracker();
let generation = 0;
let fetching = false;
let refreshPending = false;
let timer;
let poll;
let observer;

function updateTarget() {
    target.value = [...document.querySelectorAll('dialog[open]')].at(-1) || 'body';
}
function pause() { clearTimeout(timer); }
function mouseLeave(event) { if (!event.currentTarget.contains(document.activeElement)) resume(); }
function focusOut(event) { if (!event.currentTarget.contains(event.relatedTarget)) resume(); }
function resume() {
    pause();
    if (current.value && !error.value && !busy.value) timer = setTimeout(dismiss, 8000);
}
function dismiss() {
    pause();
    queue.value.shift();
    error.value = '';
    resume();
}
async function refresh() {
    if (!page.props.auth?.user?.id || !page.props.auth?.profileComplete || document.hidden) return;
    if (fetching) { refreshPending = true; return; }
    fetching = true;
    const requestGeneration = generation;
    try {
        const { data } = await axios.get('/notifications');
        if (requestGeneration !== generation) return;
        const fresh = tracker(data.items);
        const wasEmpty = !queue.value.length;
        queue.value.push(...fresh);
        if (wasEmpty && fresh.length) resume();
    } catch (exception) {
        console.warn('Could not refresh notification banners.', exception);
    } finally {
        fetching = false;
        if (refreshPending) { refreshPending = false; refresh(); }
    }
}
async function choose() {
    const item = current.value;
    if (!item || busy.value) return;
    const requestGeneration = generation;
    pause();
    busy.value = true;
    error.value = '';
    try {
        await axios.post(`/notifications/${item.id}/read`);
        if (requestGeneration !== generation) return;
        window.dispatchEvent(new CustomEvent('aadi:realtime', { detail: { type: 'notification' } }));
        dismiss();
        if (item.href) router.visit(item.href);
    } catch {
        if (requestGeneration === generation) error.value = 'Could not open this notification. Please try again.';
    } finally {
        if (requestGeneration === generation) {
            busy.value = false;
            resume();
        }
    }
}
function reset() {
    generation++;
    tracker = createNotificationTracker();
    queue.value = [];
    error.value = '';
    busy.value = false;
    pause();
    refresh();
}
function visible() { if (!document.hidden) refresh(); }

watch(() => [page.props.auth?.user?.id, page.props.auth?.profileComplete], reset);
onMounted(() => {
    updateTarget();
    observer = new MutationObserver(updateTarget);
    observer.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['open'] });
    window.addEventListener('aadi:realtime', refresh);
    document.addEventListener('visibilitychange', visible);
    poll = setInterval(refresh, 60000);
    refresh();
});
onBeforeUnmount(() => {
    generation++;
    pause();
    clearInterval(poll);
    observer?.disconnect();
    window.removeEventListener('aadi:realtime', refresh);
    document.removeEventListener('visibilitychange', visible);
});
</script>

<template>
    <Teleport :to="target">
        <div class="banner-region" aria-live="polite">
            <div v-if="current" class="banner" @mouseenter="pause" @mouseleave="mouseLeave" @focusin="pause" @focusout="focusOut">
                <button type="button" class="banner-content" :disabled="busy" @click="choose">
                    <NotificationIcon :icon="notificationPresentation(current).icon" />
                    <span class="banner-copy">
                        <span class="banner-brand">{{ notificationPresentation(current).label }}</span>
                        <strong>{{ current.title }}</strong>
                        <span v-if="current.text">{{ current.text }}</span>
                    </span>
                </button>
                <button type="button" class="dismiss" :disabled="busy" aria-label="Dismiss notification" @click="dismiss">×</button>
                <p v-if="error" class="error" role="alert">{{ error }}</p>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
.banner-region { position:fixed; z-index:3000; top:calc(16px + env(safe-area-inset-top, 0px)); right:max(16px, env(safe-area-inset-right, 0px)); width:min(390px, calc(100vw - 32px)); pointer-events:none; font-family:Quicksand, system-ui, sans-serif; }
.banner { display:flex; flex-wrap:wrap; align-items:flex-start; padding:14px; border-radius:20px; background:var(--ds-bg-surface,#fffaf0); color:var(--ds-text,#193e3b); box-shadow:0 12px 32px #00000040; pointer-events:auto; }
.banner-content { display:flex; align-items:center; gap:13px; flex:1; min-width:0; padding:0; border:0; background:transparent; color:inherit; text-align:left; cursor:pointer; }
.banner-content:disabled { opacity:.7; cursor:wait; }
.banner-copy { display:flex; flex-direction:column; gap:2px; min-width:0; padding-left:13px; border-left:1px solid var(--ds-border,#d5ded4); font-size:var(--aadi-type-body); line-height:1.4; overflow-wrap:anywhere; }
.banner-brand { color:var(--ds-accent,#17645e); font-weight:700; font-size:var(--aadi-type-caption); }
.banner-copy strong { font-size:var(--aadi-type-body); line-height:1.3; }
.dismiss { flex:none; width:32px; height:32px; margin:-6px -6px 0 4px; border:0; border-radius:8px; background:transparent; color:var(--ds-text-muted,#526a63); font-size:var(--aadi-type-heading); line-height:1; cursor:pointer; }
.dismiss:hover { background:var(--ds-bg-subtle,#e9eee5); }
.banner-content:focus-visible, .dismiss:focus-visible { outline:2px solid var(--ds-accent,#137671); outline-offset:3px; }
.error { flex-basis:100%; margin:10px 0 0; color:var(--ds-danger-text,#9a342c); font-size:var(--aadi-type-caption); }
@media (max-width:520px) { .banner-region { left:max(12px, env(safe-area-inset-left, 0px)); right:max(12px, env(safe-area-inset-right, 0px)); width:auto; margin-inline:auto; max-width:390px; } }
</style>
