<script setup>
import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';

const SLOW_AFTER_MS = 4000;
const offline = ref(false);
const backOnline = ref(false);
const slow = ref(false);
const percent = ref(null);
const barWidth = ref(0);
let slowTimer, creepTimer, hideTimer, onlineTimer, active = 0;
const stops = [];

function begin() {
    active += 1;
    if (active > 1) return;
    clearTimeout(hideTimer);
    barWidth.value = 12;
    percent.value = null;
    creepTimer = setInterval(() => { barWidth.value += (90 - barWidth.value) * 0.08; }, 250);
    slowTimer = setTimeout(() => { slow.value = true; }, SLOW_AFTER_MS);
}
function end() {
    active = Math.max(0, active - 1);
    if (active) return;
    clearInterval(creepTimer);
    clearTimeout(slowTimer);
    slow.value = false;
    barWidth.value = 100;
    hideTimer = setTimeout(() => { barWidth.value = 0; percent.value = null; }, 250);
}
function setOffline() { clearTimeout(onlineTimer); backOnline.value = false; offline.value = true; }
function setOnline() {
    if (!offline.value) return;
    offline.value = false;
    backOnline.value = true;
    onlineTimer = setTimeout(() => { backOnline.value = false; }, 3000);
}

onMounted(() => {
    offline.value = !navigator.onLine;
    window.addEventListener('offline', setOffline);
    window.addEventListener('online', setOnline);
    stops.push(
        router.on('start', begin),
        router.on('finish', end),
        router.on('progress', event => { if (event.detail.progress) percent.value = Math.round(event.detail.progress.percentage ?? 0); }),
    );
});
onBeforeUnmount(() => {
    window.removeEventListener('offline', setOffline);
    window.removeEventListener('online', setOnline);
    stops.forEach(stop => stop());
    clearInterval(creepTimer);
    clearTimeout(slowTimer);
    clearTimeout(hideTimer);
    clearTimeout(onlineTimer);
});
</script>

<template>
    <div class="net-progress" aria-hidden="true"><span :style="{ width: `${percent ?? barWidth}%`, opacity: barWidth || percent ? 1 : 0 }" /></div>
    <div v-if="offline" class="net-banner" role="alert">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 8.8a15 15 0 0 1 20 0M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M12 20h.01M3 3l18 18" /></svg>
        <div><strong>You're offline.</strong><small>Check your connection. What you typed is kept, and saving resumes when you're back.</small></div>
    </div>
    <div v-else-if="backOnline" class="net-banner is-online" role="status">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM8 12.5l2.5 2.5L16 9.5" /></svg>
        <strong>Back online.</strong>
    </div>
    <div v-else-if="slow" class="net-banner" role="status">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></svg>
        <div style="flex:1">
            <strong>{{ percent !== null ? `Uploading… ${percent}%` : 'Taking longer than usual…' }}</strong>
            <small>Your connection looks slow. Please keep this page open.</small>
            <div v-if="percent !== null" class="net-bar"><span :style="{ width: `${percent}%` }" /></div>
        </div>
    </div>
</template>
